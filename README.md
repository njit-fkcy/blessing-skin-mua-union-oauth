# blessing-skin-mua-union-oauth（mua-union-oauth）

方块次元皮肤站（Blessing Skin Server 6.x）插件：使用 MUA Union OAuth 2.0 联合认证登录皮肤站（`version 1.0.0`，命名空间 `MuaUnionOauth`）。

## 功能

- 新增 `/auth/union` 与 `/auth/union/callback` 路由：跳转 MUA Union 授权页（默认 `https://skin.mualliance.ltd/api/union/oauth2`）并在回调中用授权码换取用户信息；
- 首次 Union 登录自动创建皮肤站用户（`UserProvisioner`：邮箱冲突改占位邮箱、昵称冲突加后缀等）；
- 社区身份皮肤站（`skin-public.njit-fkcy.top` 等）禁止走联合认证，统一回到 `/auth/login`。

## 文件

- `package.json`：插件清单（`name=mua-union-oauth`、`version=1.0.0`，要求 `blessing-skin-server ^6.0.0`）
- `src/Providers/OauthServiceProvider.php`：服务注册
- `src/Controllers/OauthController.php`：Union OAuth 跳转与回调
- `src/Services/UserProvisioner.php`：用户查找/自动创建

## 安装

把本目录放到皮肤站 `plugins/mua-union-oauth/` 并启用；Union OAuth 的 `client_id` / `client_secret` 在服务器运行配置中（只存服务器，**不入库**）。

## 变更留痕

所有改动同步更新本仓库、`njit-fkcy/njitmc-changelog` 的 `changes/YYYY-MM-DD.md` 与 `njit-fkcy/njitmc-website` 的 `docs/`。
