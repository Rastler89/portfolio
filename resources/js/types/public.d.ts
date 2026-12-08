// Forma de las props públicas. Debe coincidir con App\Http\Resources\Public\*
// y con HandleInertiaRequests::site().

export type Image = {
    url: string;
    width: number | null;
    height: number | null;
    alt: string | null;
};

export type Seo = {
    title: string | null;
    description: string | null;
    og_image: string | null;
    noindex: boolean;
};

export type CmsPage = {
    key: string;
    title: string;
    path: string;
    template: string;
    body_html?: string;
    content?: Record<string, any>; // eslint-disable-line @typescript-eslint/no-explicit-any
    headline: string | null;
    intro: string | null;
    seo: Seo;
};

export type Technology = {
    name: string;
    slug: string;
};

export type ProjectCard = {
    id: number;
    slug: string;
    title: string;
    type: string;
    excerpt: string | null;
    cover: Image | null;
    github_url: string | null;
    demo_url: string | null;
    has_detail_page: boolean;
    technologies: Technology[];
};

export type ProjectSection = {
    key: string;
    title: string;
    body: string;
};

export type ProjectDetail = ProjectCard & {
    description: string | null;
    sections: ProjectSection[];
    seo: Seo;
};

export type Service = {
    id: number;
    slug: string;
    title: string;
    description: string | null;
    icon: string | null;
    sort_order: number;
};

export type Experience = {
    id: number;
    role: string;
    company: string;
    description: string | null;
    started_at: string; // YYYY-MM
    ended_at: string | null;
    is_current: boolean;
};

export type SocialLink = {
    network: string;
    url: string;
    icon: string;
};

export type Counter = {
    key: string;
    value: number;
    label: string;
};

export type Site = {
    site_name: string;
    base_url: string;
    seo: {
        title_template: string;
        default_description: string | null;
        og_image: string | null;
    };
    social_links: SocialLink[];
    counters: Counter[];
    contact_email: string | null;
    menu: MenuLink[];
};

export type MenuLink = {
    label: string;
    icon: string | null;
    url: string;
    opens_new_tab: boolean;
};

export type AuthUser = {
    id: number;
    name: string;
    email: string;
};

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            site: Site;
            auth: { user: AuthUser | null };
            portal: { name: string; email: string; client: string | null } | null;
            flash: { success: string | null; error: string | null };
        };
    }
}
