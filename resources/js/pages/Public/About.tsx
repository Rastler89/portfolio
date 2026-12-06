import Avatar from '@/components/avatar';
import ContainerPage from '@/components/container';
import CounterServices from '@/components/counter-services';
import SeoHead from '@/components/seo-head';
import Timeline from '@/components/timeline';
import TransitionPage from '@/components/transition-page';
import type { CmsPage, Experience } from '@/types/public';

type Props = {
    page: CmsPage | null;
    experience: Experience[];
};

export default function About({ page, experience }: Props) {
    const c = page?.content ?? {};

    return (
        <>
            <SeoHead seo={page?.seo} fallbackTitle="Acerca de mi" />
            <TransitionPage />
            <ContainerPage>
                <Avatar image={c.image} />
                <h1 className="text-center text-2xl leading-tight md:mt-10 md:text-left md:text-5xl">
                    {c.heading} <span className="font-bold text-secondary">{c.heading_highlight}</span>
                </h1>
                <CounterServices />
                <Timeline experience={experience} />
            </ContainerPage>
        </>
    );
}
