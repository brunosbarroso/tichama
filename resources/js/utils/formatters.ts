export function formatDateBR(value?: string | null): string {
    if (!value) {
        return '—';
    }

    const dateOnlyMatch = value.match(/^(\d{4})-(\d{2})-(\d{2})(?:T00:00:00(?:\.0+)?Z)?$/);
    if (dateOnlyMatch) {
        const [, year, month, day] = dateOnlyMatch;
        return `${day}/${month}/${year}`;
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return new Intl.DateTimeFormat('pt-BR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    }).format(date);
}

export function formatDateTimeBR(value?: string | null, withAs = false): string {
    if (!value) {
        return '—';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    const data = new Intl.DateTimeFormat('pt-BR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    }).format(date);

    const hora = new Intl.DateTimeFormat('pt-BR', {
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    }).format(date);

    return withAs ? `${data} às ${hora}` : `${data} ${hora}`;
}

export function toDateInputValue(value?: string | null): string {
    if (!value) {
        return '';
    }

    const match = value.match(/^(\d{4}-\d{2}-\d{2})/);
    return match ? match[1] : '';
}

export const CHAMADO_PRIORIDADES: Record<string, string> = {
    baixa: 'Baixa',
    media: 'Média',
    alta: 'Alta',
};

export const CHAMADO_STATUSES: Record<string, string> = {
    aberto: 'Aberto',
    em_andamento: 'Em andamento',
    concluido: 'Concluído',
    cancelado: 'Cancelado',
};

export const HISTORICO_TIPOS: Record<string, string> = {
    abertura: 'Abertura',
    tecnico: 'Atendimento',
};

export const ATIVO_PROPRIEDADES: Record<string, string> = {
    proprio: 'Próprio',
    alugado: 'Alugado',
};

export const CHECKLIST_STATUSES: Record<string, string> = {
    aberto: 'Aberto',
    em_andamento: 'Em andamento',
    concluido: 'Concluído',
    cancelado: 'Cancelado',
};

export function prioridadeLabel(prioridade: string): string {
    return CHAMADO_PRIORIDADES[prioridade] ?? prioridade;
}

export function prioridadeClasses(prioridade: string): string {
    switch (prioridade) {
        case 'alta':
            return 'bg-red-50 text-red-700 ring-red-200';
        case 'media':
            return 'bg-amber-50 text-amber-700 ring-amber-200';
        default:
            return 'bg-slate-100 text-slate-600 ring-slate-200';
    }
}

export function statusChamadoLabel(status: string): string {
    return CHAMADO_STATUSES[status] ?? status;
}

export function statusChamadoClasses(status: string): string {
    switch (status) {
        case 'em_andamento':
            return 'bg-amber-50 text-amber-700 ring-amber-200';
        case 'concluido':
            return 'bg-emerald-50 text-emerald-700 ring-emerald-200';
        case 'cancelado':
            return 'bg-slate-100 text-slate-500 ring-slate-200';
        default:
            return 'bg-brand-light text-brand ring-blue-200';
    }
}

export function historicoTipoLabel(tipo: string): string {
    return HISTORICO_TIPOS[tipo] ?? tipo;
}

export function propriedadeLabel(propriedade: string): string {
    return ATIVO_PROPRIEDADES[propriedade] ?? propriedade;
}

export function statusChecklistLabel(status: string): string {
    return CHECKLIST_STATUSES[status] ?? status;
}

export function statusChecklistClasses(status: string): string {
    switch (status) {
        case 'em_andamento':
            return 'bg-amber-50 text-amber-700 ring-amber-200';
        case 'concluido':
            return 'bg-emerald-50 text-emerald-700 ring-emerald-200';
        case 'cancelado':
            return 'bg-slate-100 text-slate-500 ring-slate-200';
        default:
            return 'bg-brand-light text-brand ring-blue-200';
    }
}
