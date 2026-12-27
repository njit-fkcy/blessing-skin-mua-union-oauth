<?php

namespace MuaUnionOauth\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * MUA 联合认证（Union OAuth）身份 → 方块次元皮肤站用户。
 *
 * - 已绑定映射的联合认证账号直接登录对应皮肤站用户；
 * - 首次登录的联合认证账号自动创建皮肤站用户（不要求社团学生验证或邀请码）；
 * - 联合认证邮箱若已被本站其他账号占用，不自动合并，改为生成占位邮箱，避免账号被接管。
 */
class UserProvisioner
{
    public static function resolve(string $sub, string $nickname, string $email, string $ip): User
    {
        $sub = trim($sub);
        if ($sub === '' || strlen($sub) > 128) {
            throw new \RuntimeException('invalid union sub');
        }
        $email = trim($email);
        $nickname = trim($nickname);

        DB::statement(
            'CREATE TABLE IF NOT EXISTS mua_union_users ('
            . 'union_sub VARCHAR(128) PRIMARY KEY, '
            . 'bs_uid INTEGER NOT NULL, '
            . 'union_nickname VARCHAR(255) NULL, '
            . 'union_email VARCHAR(255) NULL, '
            . 'created_at INTEGER NOT NULL)'
        );

        $row = DB::table('mua_union_users')->where('union_sub', $sub)->first();
        if ($row) {
            $user = User::where('uid', (int) $row->bs_uid)->first();
            if ($user) {
                try {
                    DB::table('mua_union_users')->where('union_sub', $sub)->update([
                        'union_nickname' => $nickname !== '' ? $nickname : null,
                        'union_email' => $email !== '' ? $email : null,
                    ]);
                } catch (\Throwable $e) {
                }

                return $user;
            }
            // 映射指向的用户已不存在，清理后按首次登录重新建号
            DB::table('mua_union_users')->where('union_sub', $sub)->delete();
        }

        $hash = substr(hash('sha256', $sub), 0, 16);

        $finalEmail = '';
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && !User::where('email', $email)->exists()) {
            $finalEmail = $email;
        }
        if ($finalEmail === '') {
            $finalEmail = 'union-' . $hash . '@mua-union.local';
            while (User::where('email', $finalEmail)->exists()) {
                $finalEmail = 'union-' . $hash . '+' . bin2hex(random_bytes(4)) . '@mua-union.local';
            }
        }

        $nick = $nickname !== '' ? mb_substr($nickname, 0, 32) : ('mua_' . substr($hash, 0, 8));
        $baseNick = $nick;
        $i = 1;
        while (User::where('nickname', $nick)->exists()) {
            $nick = mb_substr($baseNick, 0, 28) . '_' . $i;
            $i++;
        }

        $user = new User();
        $user->email = $finalEmail;
        $user->nickname = $nick;
        $user->score = (int) option('user_initial_score');
        $user->avatar = 0;
        $user->password = app('cipher')->hash(bin2hex(random_bytes(32)), config('secure.salt'));
        $user->ip = $ip !== '' ? $ip : '0.0.0.0';
        $user->permission = User::NORMAL;
        $user->register_at = now();
        $user->last_sign_at = now()->subDay();
        $user->verified = true;
        $user->save();

        DB::table('mua_union_users')->updateOrInsert(
            ['union_sub' => $sub],
            [
                'bs_uid' => (int) $user->uid,
                'union_nickname' => $nickname !== '' ? $nickname : null,
                'union_email' => $email !== '' ? $email : null,
                'created_at' => time(),
            ]
        );
        Log::info('mua-union-oauth account created: sub=' . $sub . ' uid=' . $user->uid);

        return $user;
    }
}
