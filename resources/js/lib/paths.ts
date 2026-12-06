/** Lee un valor anidado con notación de puntos: get(obj, 'content.headline'). */
export function getPath(obj: unknown, path: string): unknown {
    return path.split('.').reduce<unknown>((acc, key) => (acc && typeof acc === 'object' ? (acc as Record<string, unknown>)[key] : undefined), obj);
}

/** Devuelve una copia de obj con el valor cambiado en la ruta indicada. */
export function setPath<T extends Record<string, unknown>>(obj: T, path: string, value: unknown): T {
    const [head, ...rest] = path.split('.');
    const current = (obj[head] ?? {}) as Record<string, unknown>;

    return {
        ...obj,
        [head]: rest.length ? setPath(current, rest.join('.'), value) : value,
    };
}
