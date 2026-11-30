-- 保留菜单标识；只在旧按钮定义仍存在时迁移已有实际授权，重复执行不会恢复后来取消的权限。
-- 此段使用事务，迁移授权与修改目录定义须一起成功；不自动授权原本没有相关权限的账号。
START TRANSACTION;

UPDATE `admin_role`
SET `authority_list` = JSON_ARRAY_APPEND(`authority_list`, '$', 'productBatchEditUpdateManage')
WHERE `admin_type` = 'admin'
  AND JSON_CONTAINS(`authority_list`, JSON_QUOTE('all')) = 0
  AND JSON_CONTAINS(`authority_list`, JSON_QUOTE('productBatchEditManage')) = 1
  AND JSON_CONTAINS(`authority_list`, JSON_QUOTE('productBatchEditUpdateManage')) = 0
  AND EXISTS (SELECT 1 FROM `authority` WHERE `admin_type` = 'admin'
      AND `authority_sn` = 'productBatchEditManage'
      AND JSON_SEARCH(COALESCE(NULLIF(TRIM(`child_auth`), ''), '[]'), 'one', 'productBatchEditManage', NULL, '$[*].authSn', '$[*].auth_sn') IS NOT NULL);

UPDATE `admin_user`
SET `auth_list` = JSON_ARRAY_APPEND(`auth_list`, '$', 'productBatchEditUpdateManage')
WHERE `admin_type` = 'admin' AND `role_id` = 0
  AND JSON_CONTAINS(`auth_list`, JSON_QUOTE('all')) = 0
  AND JSON_CONTAINS(`auth_list`, JSON_QUOTE('productBatchEditManage')) = 1
  AND JSON_CONTAINS(`auth_list`, JSON_QUOTE('productBatchEditUpdateManage')) = 0
  AND EXISTS (SELECT 1 FROM `authority` WHERE `admin_type` = 'admin'
      AND `authority_sn` = 'productBatchEditManage'
      AND JSON_SEARCH(COALESCE(NULLIF(TRIM(`child_auth`), ''), '[]'), 'one', 'productBatchEditManage', NULL, '$[*].authSn', '$[*].auth_sn') IS NOT NULL);

UPDATE `authority`
SET `child_auth` = JSON_SET(`child_auth`, JSON_UNQUOTE(JSON_SEARCH(COALESCE(NULLIF(TRIM(`child_auth`), ''), '[]'), 'one', 'productBatchEditManage', NULL, '$[*].authSn', '$[*].auth_sn')), 'productBatchEditUpdateManage')
WHERE `admin_type` = 'admin' AND `authority_sn` = 'productBatchEditManage'
  AND JSON_SEARCH(COALESCE(NULLIF(TRIM(`child_auth`), ''), '[]'), 'one', 'productBatchEditManage', NULL, '$[*].authSn', '$[*].auth_sn') IS NOT NULL;

COMMIT;
