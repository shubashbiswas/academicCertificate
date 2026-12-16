<?php
/**
 * @file plugins/generic/academicCertificate/classes/services/EditorEligibilityService.php
 *
 * Resolves eligible journal/section editors for editorial service certificates (OJS 3.5 LTS).
 */

namespace APP\plugins\generic\academicCertificate\classes\services;

use APP\facades\Repo;
use PKP\security\Role;

class EditorEligibilityService {

    /**
     * Return editorial staff (Journal Managers / Section Editors) assigned in the given context.
     *
     * @param int $contextId
     * @param object $dao CertificateDAO
     * @return array<int,array<string,mixed>>
     */
    public static function getEligibleEditors(int $contextId, $dao): array {
        if ($contextId < 1 || !$dao) {
            return array();
        }

        $managerRole = self::getManagerRoleId();
        $subEditorRole = self::getSubEditorRoleId();

        try {
            $result = $dao->retrieve(
                'SELECT DISTINCT u.user_id, u.email, MIN(ug.role_id) AS primary_role_id
                 FROM users u
                 INNER JOIN user_user_groups uug ON u.user_id = uug.user_id
                 INNER JOIN user_groups ug ON uug.user_group_id = ug.user_group_id
                 WHERE ug.context_id = ?
                   AND ug.role_id IN (?, ?)
                   AND (uug.date_end IS NULL OR uug.date_end > NOW())
                 GROUP BY u.user_id, u.email
                 ORDER BY primary_role_id ASC, u.user_id ASC
                 LIMIT 200',
                array($contextId, $managerRole, $subEditorRole)
            );

            if (!$result) {
                return array();
            }

            $editors = array();
            foreach ($result as $row) {
                $row = (array) $row;
                $userId = (int) ($row['user_id'] ?? 0);
                if ($userId < 1) {
                    continue;
                }
                $roleId = (int) ($row['primary_role_id'] ?? $subEditorRole);
                $fullName = '';
                $email = (string) ($row['email'] ?? '');

                if (class_exists('APP\facades\Repo')) {
                    try {
                        $user = Repo::user()->get($userId);
                        if ($user) {
                            $fullName = trim((string) $user->getFullName());
                            if (!$email) {
                                $email = (string) $user->getEmail();
                            }
                        }
                    } catch (\Throwable $e) {
                        // Fall through to DB lookup
                    }
                }

                if ($fullName === '') {
                    $fullName = $email ?: ('Editor #' . $userId);
                }

                $editors[] = array(
                    'id' => $userId,
                    'name' => $fullName,
                    'email' => $email,
                    'roleId' => $roleId,
                    'roleLabel' => self::formatRoleLabel($roleId),
                );
            }

            return $editors;
        } catch (\Throwable $e) {
            error_log('AcademicCertificate: getEligibleEditors failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * Resolve an editorial role label for a user in the given context.
     *
     * @param int $userId
     * @param int $contextId
     * @param object $dao
     * @return string
     */
    public static function resolveEditorRoleForUser(int $userId, int $contextId, $dao): string {
        if ($userId < 1 || $contextId < 1 || !$dao) {
            return 'Editor';
        }

        try {
            $result = $dao->retrieve(
                'SELECT MIN(ug.role_id) AS primary_role_id
                 FROM user_user_groups uug
                 INNER JOIN user_groups ug ON uug.user_group_id = ug.user_group_id
                 WHERE uug.user_id = ? AND ug.context_id = ? AND ug.role_id IN (?, ?)',
                array($userId, $contextId, self::getManagerRoleId(), self::getSubEditorRoleId())
            );
            $row = $result ? $result->current() : null;
            if ($row) {
                $row = (array) $row;
                if (!empty($row['primary_role_id'])) {
                    return self::formatRoleLabel((int) $row['primary_role_id']);
                }
            }
        } catch (\Throwable $e) {
            error_log('AcademicCertificate: resolveEditorRoleForUser failed: ' . $e->getMessage());
        }

        return 'Editor';
    }

    /**
     * Verify whether a user exists in the system.
     */
    public static function userExists(int $userId, $dao): bool {
        if ($userId < 1 || !$dao) {
            return false;
        }
        try {
            $result = $dao->retrieve('SELECT user_id FROM users WHERE user_id = ? LIMIT 1', array($userId));
            return (bool) ($result && $result->current());
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Map OJS role ID to readable editorial role label.
     */
    public static function formatRoleLabel(int $roleId): string {
        if ($roleId === self::getManagerRoleId()) {
            return 'Journal Editor';
        }
        if ($roleId === self::getSubEditorRoleId()) {
            return 'Section Editor';
        }
        return 'Editorial Board Member';
    }

    private static function getManagerRoleId(): int {
        return defined('PKP\security\Role::ROLE_ID_MANAGER') ? Role::ROLE_ID_MANAGER : 0x00000010;
    }

    private static function getSubEditorRoleId(): int {
        return defined('PKP\security\Role::ROLE_ID_SUB_EDITOR') ? Role::ROLE_ID_SUB_EDITOR : 0x00000011;
    }
}
