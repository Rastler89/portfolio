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
    return (
        <>
            <SeoHead seo={page?.seo} fallbackTitle="Acerca de mi" />
            <TransitionPage />
            <ContainerPage>
                <Avatar />
                <h1 className="text-center text-2xl leading-tight md:mt-10 md:text-left md:text-5xl">
                    Toda mi <span className="font-bold text-secondary">trayectoria profesional</span>
                </h1>
                <CounterServices />
                <Timeline experience={experience} />
            </ContainerPage>
        </>
    );
}
