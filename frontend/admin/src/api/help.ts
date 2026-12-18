import { request } from './http'
import type {
    HelpArticle,
    HelpArticleCreateRequest,
    HelpArticleEnvelope,
    HelpArticleListResponse,
    HelpArticleSummary,
    HelpArticleUpdateRequest,
} from './types'

/** GET /api/v1/help — каталог опубликованных статей (без тела). */
export async function fetchHelpArticles(search?: string): Promise<HelpArticleSummary[]> {
    const query = search !== undefined && search !== '' ? `?search=${encodeURIComponent(search)}` : ''
    const response = await request<HelpArticleListResponse>(`/help${query}`)

    return response.data
}

/** GET /api/v1/help/{slug} — одна опубликованная статья с телом. */
export async function fetchHelpArticle(slug: string): Promise<HelpArticle> {
    const envelope = await request<HelpArticleEnvelope>(`/help/${encodeURIComponent(slug)}`)

    return envelope.data
}

/** GET /api/v1/help/context/{context} — контекстная подсказка по ключу. */
export async function fetchHelpByContext(context: string): Promise<HelpArticle> {
    const envelope = await request<HelpArticleEnvelope>(`/help/context/${encodeURIComponent(context)}`)

    return envelope.data
}

/** GET /api/v1/help-articles — список для редактора (включая черновики). */
export async function fetchHelpArticlesForEditor(): Promise<HelpArticleSummary[]> {
    const response = await request<HelpArticleListResponse>('/help-articles')

    return response.data
}

/** GET /api/v1/help-articles/{id} — одна статья для редактора (включая черновик). */
export async function fetchHelpArticleForEditor(id: number): Promise<HelpArticle> {
    const envelope = await request<HelpArticleEnvelope>(`/help-articles/${id}`)

    return envelope.data
}

/** POST /api/v1/help-articles — создать статью. */
export async function createHelpArticle(payload: HelpArticleCreateRequest): Promise<HelpArticle> {
    const envelope = await request<HelpArticleEnvelope>('/help-articles', {
        method: 'POST',
        body: payload,
    })

    return envelope.data
}

/** PUT /api/v1/help-articles/{id} — обновить статью. */
export async function updateHelpArticle(
    id: number,
    payload: HelpArticleUpdateRequest,
): Promise<HelpArticle> {
    const envelope = await request<HelpArticleEnvelope>(`/help-articles/${id}`, {
        method: 'PUT',
        body: payload,
    })

    return envelope.data
}

/** DELETE /api/v1/help-articles/{id} — удалить статью (204). */
export function deleteHelpArticle(id: number): Promise<void> {
    return request<void>(`/help-articles/${id}`, { method: 'DELETE' })
}
