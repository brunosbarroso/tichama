export interface AuthUser {
    id: number;
    name: string;
    username: string;
    email: string | null;
    unidade_id: number | null;
    setor_id: number | null;
    area_id: number | null;
    roles: string[];
    acessos: string[];
    areas_supervisionadas?: Array<{ id: number; nome: string }>;
    can_access_admin: boolean;
}

export interface ModuloConfig {
    key: string;
    label: string;
    descricao: string;
    icone: string;
    home: string;
}

export interface FlashMessages {
    success?: string | null;
    error?: string | null;
}

export interface SharedPageProps {
    appName: string;
    auth: {
        user: AuthUser | null;
    };
    modulos: {
        disponiveis: ModuloConfig[];
        ativo: string | null;
    };
    flash: FlashMessages;
    currentRoute: string | null;
    errors: Record<string, string>;
    [key: string]: unknown;
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface PaginatedData<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
    prev_page_url: string | null;
    next_page_url: string | null;
}

export interface UnidadeItem {
    id: number;
    nome: string;
    setores_count?: number;
    chamados_count?: number;
    setores?: Array<{ id: number; nome: string }>;
    created_at?: string;
}

export interface SetorItem {
    id: number;
    unidade_id: number;
    nome: string;
    unidade?: {
        id: number;
        nome: string;
    };
    chamados_count?: number;
    created_at?: string;
}

export interface AreaItem {
    id: number;
    nome: string;
    slug?: string;
    chamados_count?: number;
    ativos_count?: number;
    tipos_ativos?: TipoAtivoOption[];
    created_at?: string;
}

export interface TipoAtivoOption {
    id: number;
    area_id?: number;
    nome: string;
}

export interface TipoAtivoItem {
    id: number;
    area_id: number;
    nome: string;
    area?: {
        id: number;
        nome: string;
    };
    ativos_count?: number;
    created_at: string;
}

export interface MaterialItem {
    id: number;
    nome: string;
    unidade_medida: string;
    descricao: string | null;
    atendimentos_count?: number;
    tipos_ativos?: Array<{
        id: number;
        nome: string;
        area?: {
            id: number;
            nome: string;
        };
    }>;
    recomendado?: boolean;
    pivot?: {
        quantidade: number | string;
    };
}

export interface DefinicaoProblemaItem {
    id: number;
    area_id: number;
    nome: string;
    area?: {
        id: number;
        nome: string;
    };
    atendimentos_count?: number;
    created_at?: string;
}

export interface AtivoItem {
    id: number;
    area_id: number;
    tipo_ativo_id: number;
    unidade_id: number;
    setor_id: number;
    descricao: string;
    propriedade: 'proprio' | 'alugado';
    data_garantia: string | null;
    chamados_count?: number;
    area?: { id: number; nome: string };
    tipo_ativo?: { id: number; nome: string };
    unidade?: { id: number; nome: string };
    setor?: { id: number; nome: string };
    created_at?: string;
}

export interface ChamadoHistoricoItem {
    id: number;
    tipo: string;
    descricao: string;
    created_at: string;
    user?: {
        id: number;
        name: string;
        username: string;
    } | null;
}

export interface TecnicoItem {
    id: number;
    name: string;
    username: string;
}

export interface AtendimentoItem {
    id: number;
    descricao_situacao: string;
    descricao_problema: string;
    created_at: string;
    tecnico?: {
        id: number;
        name: string;
        username: string;
    } | null;
    definicao_problema?: {
        id: number;
        nome: string;
    } | null;
    materiais?: MaterialItem[];
}

export interface ChecklistResumoItem {
    id: number;
    titulo: string;
    status: 'aberto' | 'em_andamento' | 'concluido' | 'cancelado';
    itens?: Array<{ id: number; concluido: boolean }>;
}

export interface ChecklistAnexoItem {
    id: number;
    checklist_id: number;
    checklist_item_id: number | null;
    user_id: number | null;
    nome_original: string;
    mime_type: string | null;
    tamanho: number;
    url: string;
    eh_imagem: boolean;
    created_at?: string;
}

export interface GaleriaAnexoEntry {
    anexo: ChecklistAnexoItem;
    origem: string;
}

export type ChecklistItemStatus = 'pendente' | 'em_execucao' | 'alerta' | 'concluido';

export interface ChecklistItemEntry {
    id: number;
    checklist_id: number;
    descricao: string;
    concluido: boolean;
    status: ChecklistItemStatus;
    observacao: string | null;
    ordem: number;
    anexos?: ChecklistAnexoItem[];
    created_at?: string;
    updated_at?: string;
}

export interface TipoChecklistItem {
    id: number;
    nome: string;
    checklists_count?: number;
    created_at?: string;
}

export interface ChecklistItem {
    id: number;
    user_id: number;
    area_id: number;
    tipo_checklist_id: number;
    unidade_id: number;
    setor_id: number;
    titulo: string;
    descricao: string | null;
    status: 'aberto' | 'em_andamento' | 'concluido' | 'cancelado';
    data_fim: string | null;
    created_at: string;
    updated_at: string;
    itens_count?: number;
    itens_concluidos_count?: number;
    itens_alerta_count?: number;
    chamados_count?: number;
    user?: {
        id: number;
        name: string;
        username: string;
    } | null;
    area?: { id: number; nome: string };
    tipo_checklist?: { id: number; nome: string };
    unidade?: { id: number; nome: string };
    setor?: { id: number; nome: string };
    itens?: ChecklistItemEntry[];
    anexos_gerais?: ChecklistAnexoItem[];
    chamados?: ChamadoItem[];
}

export interface ChamadoItem {
    id: number;
    area_id: number;
    unidade_id: number;
    setor_id: number;
    ativo_id: number | null;
    definicao_problema_id: number | null;
    titulo: string;
    descricao: string;
    prioridade: 'baixa' | 'media' | 'alta';
    status: 'aberto' | 'em_andamento' | 'concluido' | 'cancelado';
    created_at: string;
    updated_at: string;
    user?: {
        id: number;
        name: string;
        username: string;
    } | null;
    area?: { id: number; nome: string };
    unidade?: { id: number; nome: string };
    setor?: { id: number; nome: string };
    ativo?: {
        id: number;
        descricao: string;
        tipo_ativo_id?: number;
        tipo_ativo?: { id: number; nome: string };
    } | null;
    definicao_problema?: { id: number; nome: string } | null;
    tecnico?: {
        id: number;
        name: string;
        username: string;
    } | null;
    atendimento?: AtendimentoItem | null;
    historicos?: ChamadoHistoricoItem[];
    checklists?: ChecklistResumoItem[];
}
