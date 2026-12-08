import { apiRequest } from './client';

/**
 * One order field the transactional emails can carry (CON-501,
 * REST\TransactionalOrderFieldsEndpoint). `example` is a value from one of
 * the shop's recent orders — customer data, shown to the admin only.
 */
export interface TransactionalOrderField {
  /** `billing_company`, `shipping_company` or `meta:<order meta key>` — what the settings save. */
  id: string;
  /** The meta key as stored, or the company name's label. */
  name: string;
  /** The merge tag, without braces. */
  tag: string;
  /** '' when no recent order carries the field. */
  example: string;
  /** How many of the recent checkout orders carry it. */
  count: number;
  /** Ticked in the saved settings. */
  ticked: boolean;
}

export interface TransactionalOrderFieldsResponse {
  /** Ticked first, then by count. */
  fields: TransactionalOrderField[];
}

export function getTransactionalOrderFields(signal?: AbortSignal): Promise<TransactionalOrderFieldsResponse> {
  return apiRequest<TransactionalOrderFieldsResponse>('/transactional/order-fields', { signal });
}
