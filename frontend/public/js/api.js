import { API_BASE_URL } from './config.js';

export class ApiError extends Error {
  constructor(message, status, fields = {}) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.fields = fields;
  }
}

const FETCH_PADRAO = (entrada, opcoes) => globalThis.fetch(entrada, opcoes);

async function lerJson(response) {
  try {
    return await response.json();
  } catch {
    return null;
  }
}

export function montarQuery(parametros = {}) {
  const query = new URLSearchParams();

  Object.entries(parametros).forEach(([chave, valor]) => {
    if (valor !== undefined && valor !== null && valor !== '') {
      query.set(chave, String(valor));
    }
  });

  const texto = query.toString();

  return texto === '' ? '' : `?${texto}`;
}

export function criarCliente({ baseUrl = API_BASE_URL, fetchImpl = FETCH_PADRAO } = {}) {
  async function enviar(path, { method = 'GET', body, accept = 'application/json' } = {}) {
    const options = { method, headers: { Accept: accept } };

    if (body !== undefined) {
      options.headers['Content-Type'] = 'application/json';
      options.body = JSON.stringify(body);
    }

    try {
      return await fetchImpl(`${baseUrl}${path}`, options);
    } catch {
      throw new ApiError(
        'Não foi possível conectar ao servidor. Verifique se o backend está em execução.',
        0,
      );
    }
  }

  async function falhar(response) {
    const erro = (await lerJson(response))?.error;

    throw new ApiError(
      erro?.message ?? `Erro inesperado (HTTP ${response.status}).`,
      response.status,
      erro?.fields ?? {},
    );
  }

  async function request(path, opcoes = {}) {
    const response = await enviar(path, opcoes);

    if (response.status === 204) {
      return null;
    }

    if (!response.ok) {
      return falhar(response);
    }

    const payload = await lerJson(response);

    if (payload === null) {
      throw new ApiError(
        `Resposta inesperada do servidor (HTTP ${response.status}): o corpo não é JSON.`,
        response.status,
      );
    }

    return payload;
  }

  async function arquivo(path) {
    const response = await enviar(path, { accept: 'text/csv' });

    if (!response.ok) {
      return falhar(response);
    }

    return response.blob();
  }

  return { request, arquivo };
}

export function criarPessoasApi(opcoes = {}) {
  const { request, arquivo } = criarCliente(opcoes);

  return {
    listar: async () => (await request('/pessoas')).data,

    pesquisar: async (parametros = {}) => {
      const resposta = await request(`/pessoas${montarQuery(parametros)}`);

      return { itens: resposta.data, meta: resposta.meta };
    },

    exportar: async (parametros = {}) => arquivo(`/pessoas/exportar${montarQuery(parametros)}`),

    buscar: async (id) => (await request(`/pessoas/${id}`)).data,

    criar: async (dados) => (await request('/pessoas', { method: 'POST', body: dados })).data,

    atualizar: async (id, dados) => (await request(`/pessoas/${id}`, { method: 'PUT', body: dados })).data,

    remover: async (id) => request(`/pessoas/${id}`, { method: 'DELETE' }),
  };
}

export function criarEnderecosApi(opcoes = {}) {
  const { request } = criarCliente(opcoes);

  return {
    daPessoa: async (pessoaId) => (await request(`/pessoas/${pessoaId}/enderecos`)).data,

    buscar: async (id) => (await request(`/enderecos/${id}`)).data,

    criar: async (pessoaId, dados) => (
      await request(`/pessoas/${pessoaId}/enderecos`, { method: 'POST', body: dados })
    ).data,

    atualizar: async (id, dados) => (await request(`/enderecos/${id}`, { method: 'PUT', body: dados })).data,

    remover: async (id) => request(`/enderecos/${id}`, { method: 'DELETE' }),
  };
}

export function criarEstatisticasApi(opcoes = {}) {
  const { request } = criarCliente(opcoes);

  return {
    resumo: async () => (await request('/estatisticas')).data,
  };
}

export const pessoasApi = criarPessoasApi();
export const enderecosApi = criarEnderecosApi();
export const estatisticasApi = criarEstatisticasApi();
