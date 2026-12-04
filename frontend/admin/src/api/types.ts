/**
 * Типы API — только из сгенерированной схемы `contracts/openapi.yaml`.
 * Руками здесь ничего не описываем: `npm run generate:api` пересоздаёт
 * `schema.d.ts`, а эти алиасы дают короткие имена в компонентах.
 */
import type { components } from './schema'

export type User = components['schemas']['User']
export type UserEnvelope = components['schemas']['UserEnvelope']
export type UserListResponse = components['schemas']['UserListResponse']
export type UserCreateRequest = components['schemas']['UserCreateRequest']
export type UserUpdateRequest = components['schemas']['UserUpdateRequest']
export type TokenRequest = components['schemas']['TokenRequest']
export type TokenResponse = components['schemas']['TokenResponse']
export type Role = components['schemas']['Role']
export type RoleEnvelope = components['schemas']['RoleEnvelope']
export type RoleListResponse = components['schemas']['RoleListResponse']
export type RoleRequest = components['schemas']['RoleRequest']
export type AssignRoleRequest = components['schemas']['AssignRoleRequest']

