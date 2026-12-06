export type FieldSchema = {
    name: string;
    label: string;
    type:
        | 'text'
        | 'textarea'
        | 'email'
        | 'url'
        | 'number'
        | 'checkbox'
        | 'select'
        | 'icon'
        | 'month'
        | 'date'
        | 'color'
        | 'image'
        | 'lines'
        | 'tags'
        | 'richtext'
        | 'repeater';
    hint?: string;
    required?: boolean;
    rows?: number;
    max?: number;
    prefix?: string;
    step?: string;
    options?: { value: string; label: string }[];
    suggestions?: string[];
    add_label?: string;
    fields?: FieldSchema[];
};

export type CardSchema = {
    title: string;
    side?: boolean;
    fields: FieldSchema[];
};

export type ImageValue = { id: number; url: string } | null;
