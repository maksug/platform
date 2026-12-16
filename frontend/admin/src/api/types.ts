/**
 * Типы API — только из сгенерированной схемы `contracts/openapi.yaml`.
 * Руками здесь ничего не описываем: `npm run generate:api` пересоздаёт
 * `schema.d.ts`, а эти алиасы дают короткие имена в компонентах.
 */
import type { components, operations } from './schema'

export type User = components['schemas']['User']
export type UserEnvelope = components['schemas']['UserEnvelope']
export type UserListResponse = components['schemas']['UserListResponse']
export type UserCreateRequest = components['schemas']['UserCreateRequest']
export type UserUpdateRequest = components['schemas']['UserUpdateRequest']
export type UserBlockRequest = components['schemas']['UserBlockRequest']
export type TokenRequest = components['schemas']['TokenRequest']
export type TokenResponse = components['schemas']['TokenResponse']
export type Role = components['schemas']['Role']
export type RoleEnvelope = components['schemas']['RoleEnvelope']
export type RoleListResponse = components['schemas']['RoleListResponse']
export type RoleRequest = components['schemas']['RoleRequest']
export type AssignRoleRequest = components['schemas']['AssignRoleRequest']
export type AuditLog = components['schemas']['AuditLog']
export type AuditLogListResponse = components['schemas']['AuditLogListResponse']

/**
 * Фильтры журнала выведены из операции контракта, а не переписаны руками:
 * новое значение `action` сломает type-check, а не промолчит.
 */
export type AuditLogsQuery = NonNullable<operations['listAuditLogs']['parameters']['query']>
export type AuditSubjectFilter = NonNullable<AuditLogsQuery['subject']>
export type AuditActionFilter = NonNullable<AuditLogsQuery['action']>

