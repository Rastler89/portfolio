import type { Seo } from '@/types/public';
import { Head, usePage } from '@inertiajs/react';

/**
 * <title> y metas de cada página pública. Con SSR llegan en el HTML.
 */
const SeoHead = ({ seo, fallbackTitle }: { seo?: Partial<Seo> | null; fallbackTitle?: string }) => {
    const { site } = usePage().props;
    const pageTitle = seo?.title || fallbackTitle;
    const title = pageTitle ? site.seo.title_template.replace('%s', pageTitle) : site.site_name;
    const description = seo?.description || site.seo.default_description;
    const image = seo?.og_image || site.seo.og_image;
    const url = site.base_url + usePage().url.split('?')[0];

    return (
        <Head title={title}>
            {description && <meta head-key="description" name="description" content={description} />}
            <link head-key="canonical" rel="canonical" href={url} />
            <meta head-key="og:type" property="og:type" content="website" />
            <meta head-key="og:title" property="og:title" content={title} />
            {description && <meta head-key="og:description" property="og:description" content={description} />}
            <meta head-key="og:url" property="og:url" content={url} />
            {image && <meta head-key="og:image" property="og:image" content={image.startsWith('http') ? image : site.base_url + image} />}
            {seo?.noindex && <meta head-key="robots" name="robots" content="noindex,follow" />}
        </Head>
    );
};

export default SeoHead;
