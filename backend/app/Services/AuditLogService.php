<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * AuditLogService — الكاتب الوحيد لجدول audit_logs (التصميم §10).
 *
 * الأمان:
 * - كل الأعمدة (actor_id, actor_role, action, entity_type, entity_id,
 *   before_data, after_data, ip_address, user_agent) تُحدَّد من كود النظام،
 *   وليس من أي طلب مستخدم — $fillable فارغ في الـModel، والكتابة عبر forceFill.
 * - لا تُسجَّل بيانات حساسة أبدًا: تُفلتَر أي مفاتيح تطابق
 *   password/token/secret/authorization (بما فيها المتداخلة في JSON) قبل الكتابة.
 * - ip_address / user_agent اختيارية ويُمررها الـController (طبقة HTTP) —
 *   الـService نفسه لا يلمس Request أبدًا (لا HTTP logic داخل Services).
 * - تُستدعى داخل نفس معاملة العملية الحساسة (لا سجلّ بلا عملية، ولا عملية بلا سجلّ).
 */
class AuditLogService
{
    /** أنماط المفاتيح الحساسة الممنوعة من الدخول إلى سجل التدقيق. */
    private const SENSITIVE_KEY_PATTERN = '/password|passwd|token|secret|authorization|api[_-]?key|private[_-]?key/i';

    /**
     * تسجيل حدث تدقيق.
     *
     * @param  array<string, mixed>|null  $before  لقطة الحالة قبل (تُفلتر من الحساس)
     * @param  array<string, mixed>|null  $after   لقطة الحالة بعد (تُفلتر من الحساس)
     */
    public function record(
        string $action,
        string $entityType,
        ?int $entityId = null,
        ?array $before = null,
        ?array $after = null,
        ?int $actorId = null,
        string $actorRole = 'system',
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): AuditLog {
        $log = new AuditLog();
        $log->forceFill([
            'actor_id' => $actorId,
            'actor_role' => in_array($actorRole, ['admin', 'customer', 'system'], true) ? $actorRole : 'system',
            'action' => mb_substr($action, 0, 50),
            'entity_type' => mb_substr($entityType, 0, 50),
            'entity_id' => $entityId,
            'before_data' => $this->sanitize($before),
            'after_data' => $this->sanitize($after),
            'ip_address' => $ipAddress !== null ? mb_substr($ipAddress, 0, 45) : null,
            'user_agent' => $userAgent !== null ? mb_substr($userAgent, 0, 255) : null,
        ]);
        $log->save();

        return $log;
    }

    /**
     * فلترة مفاتيح حساسة من بيانات التدقيق (عميقة — تشمل JSON المتداخل).
     * أي مفتاح يطابق password/token/secret/... يُستبعد قبل الكتابة.
     */
    private function sanitize(?array $data): ?array
    {
        if ($data === null) {
            return null;
        }

        $result = [];
        foreach ($data as $key => $value) {
            if (is_string($key) && preg_match(self::SENSITIVE_KEY_PATTERN, $key)) {
                continue; // لا تُسجَّل كلمة مرور/توكن/سر أبدًا
            }
            $result[$key] = is_array($value) ? $this->sanitize($value) : $value;
        }

        return $result;
    }

    /** قراءة سجل تدقيق واحد (للأدمن/التحقيق). */
    public function find(int $id): AuditLog
    {
        $log = AuditLog::find($id);
        if (! $log) {
            throw (new ModelNotFoundException())->setModel(AuditLog::class, $id);
        }

        return $log;
    }

    /**
     * قائمة سجلات التدقيق — Read-only (لا تعديل عبر API أبدًا).
     * فلاتر: action / entity_type — كلها Parameterized عبر Eloquent.
     */
    public function paginate(?string $action = null, ?string $entityType = null, int $perPage = 20): LengthAwarePaginator
    {
        return AuditLog::query()
            ->when($action !== null && $action !== '', fn ($q) => $q->where('action', $action))
            ->when($entityType !== null && $entityType !== '', fn ($q) => $q->where('entity_type', $entityType))
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }
}
