import CoverParticles from '@/components/cover-particles';
import Introduction from '@/components/introduction';
import Modal from '@/components/modal';
import SeoHead from '@/components/seo-head';
import TransitionPage from '@/components/transition-page';
import type { CmsPage, ProjectCard } from '@/types/public';
import { usePage } from '@inertiajs/react';

type Props = {
    page: CmsPage | null;
    featured_projects: ProjectCard[];
};

export default function Home({ page }: Props) {
    // "Contacta conmigo" abre el modal con ?show=true, como en la web original.
    const c = page?.content ?? {};
    const show = new URLSearchParams(usePage().url.split('?')[1] ?? '').has('show');

    return (
        <main>
            <SeoHead seo={page?.seo} fallbackTitle="Inicio" />
            <TransitionPage />
            <div className="flex h-full min-h-[100vh] bg-gradient-cover bg-no-repeat">
                <CoverParticles />
                <Introduction
                    headline={c.headline ?? ''}
                    typedPhrases={c.typed_phrases ?? []}
                    intro={c.intro ?? ''}
                    image={c.image ?? null}
                    primaryLabel={c.primary_button_label ?? ''}
                    primaryUrl={c.primary_button_url ?? '/portfolio'}
                    contactLabel={c.contact_button_label ?? ''}
                />
                {show && <Modal />}
            </div>
        </main>
    );
}
