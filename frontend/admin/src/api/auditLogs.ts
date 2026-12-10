import { request } from './http'
import type { AuditLogListResponse, AuditLogsQuery } from './types'

/**
 * Параметры списка: фильтры из контракта + `page`.
 * Laravel-пагинатор принимает `page` неявно, поэтому в контракте его нет.
 */
export type ListAuditLogsParams = AuditLogsQuery & { page?: number }

function toQuery(params: ListAuditLogsParams): string {
    const query = new URLSearchParams()

    if (params.causer_id !== undefined && params.causer_id !== null) {
        query.set('causer_id', String(params.causer_id))
    }
    if (params.subject) {
        query.set('subject', params.subject)
    }
    if (params.subject_id !== undefined && params.subject_id !== null) {
        query.set('subject_id', String(params.subject_id))
    }
    if (params.action) {
        query.set('action', params.action)
    }
    if (params.from) {
        query.set('from', params.from)
    }
    if (params.to) {
        query.set('to', params.to)
    }
    if (params.page !== undefined) {
        query.set('page', String(params.page))
    }
    if (params.per_page !== undefined) {
        query.set('per_page', String(params.per_page))
    }

    const serialized = query.toString()

    return serialized === '' ? '' : `?${serialized}`
}

/**
 * GET /api/v1/audit-logs — страница журнала действий.
 *
 * Только чтение, доступна роли admin. Сортировка на сервере: от новых
 * записей к старым.
 */
export function fetchAuditLogs(params: ListAuditLogsParams = {}): Promise<AuditLogListResponse> {
    return request<AuditLogListResponse>(`/audit-logs${toQuery(params)}`)
}
