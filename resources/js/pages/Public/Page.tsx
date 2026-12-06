import ContainerPage from '@/components/container';
import SeoHead from '@/components/seo-head';
import TransitionPage from '@/components/transition-page';
import type { CmsPage } from '@/types/public';

/**
 * Plantilla de las páginas creadas desde el panel.
 */
export default function Page({ page }: { page: CmsPage }) {
    return (
        <>
            <SeoHead seo={page.seo} />
            <ContainerPage>
                <TransitionPage />
                <article className="mx-auto max-w-3xl pb-32">
                    <h1 className="mb-8 text-center text-3xl leading-tight font-bold text-secondary md:text-5xl">{page.title}</h1>
                    {/* HTML generado en el servidor desde Markdown, sin HTML crudo del autor */}
                    <div className="page-content" dangerouslySetInnerHTML={{ __html: page.body_html ?? '' }} />
                </article>
            </ContainerPage>
        </>
    );
}
