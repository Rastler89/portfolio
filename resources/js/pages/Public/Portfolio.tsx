import AvatarPortfolio from '@/components/avatar-portfolio';
import CircleImage from '@/components/circle-image';
import ContainerPage from '@/components/container';
import PortfolioBox from '@/components/portfolio-box';
import SeoHead from '@/components/seo-head';
import TransitionPage from '@/components/transition-page';
import type { CmsPage, ProjectCard } from '@/types/public';

type Props = {
    page: CmsPage | null;
    projects: ProjectCard[];
};

export default function Portfolio({ page, projects }: Props) {
    const c = page?.content ?? {};

    return (
        <ContainerPage>
            <SeoHead seo={page?.seo} fallbackTitle="Portfolio" />
            <TransitionPage />
            <AvatarPortfolio image={c.image} />
            <CircleImage />
            <div className="flex h-full flex-col justify-center">
                <h1 className="text-center text-2xl leading-tight md:mb-5 md:text-4xl">
                    {c.heading} <span className="font-bold text-secondary">{c.heading_highlight}</span>
                </h1>
                <div className="relative z-10 mx-auto mt-4 grid max-w-5xl gap-6 md:grid-cols-4">
                    {projects.map((project) => (
                        <PortfolioBox key={project.id} data={project} />
                    ))}
                </div>
            </div>
        </ContainerPage>
    );
}
