const API_PORTA = '8081';
const API_PADRAO = `http://localhost:${API_PORTA}`;

export function resolverUrlDaApi(local = globalThis.location) {
  if (!local || !/^https?:$/.test(local.protocol ?? '') || !local.hostname) {
    return API_PADRAO;
  }

  return `${local.protocol}//${local.hostname}:${API_PORTA}`;
}

export const API_BASE_URL = resolverUrlDaApi();
