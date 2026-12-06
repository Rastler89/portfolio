import ContainerPage from '@/components/container';
import SeoHead from '@/components/seo-head';
import Technologies from '@/components/technologies';
import TransitionPage from '@/components/transition-page';
import type { ProjectDetail } from '@/types/public';

export default function Project({ project }: { project: ProjectDetail }) {
    return (
        <>
            <SeoHead seo={project.seo} />
            <ContainerPage>
                <TransitionPage />
                <div className="flex h-full flex-col justify-center">
                    <h1 className="mb-5 text-center text-2xl leading-tight font-bold text-secondary md:text-5xl">{project.title}</h1>
                    <div className="mb-3 flex flex-wrap gap-2">
                        {project.technologies.map((technology) => (
                            <Technologies key={technology.slug} data={technology} />
                        ))}
                    </div>
                    <div className="flex h-full flex-col justify-center">
                        {project.cover && (
                            <img
                                src={project.cover.url}
                                alt={project.cover.alt ?? project.title}
                                width={project.cover.width ?? 1920}
                                height={project.cover.height ?? 1080}
                                className="mb-5 h-auto w-full rounded-lg shadow-lg md:h-auto"
                            />
                        )}
                        {project.description && <p className="mb-5 text-center text-sm md:text-lg">{project.description}</p>}
                        {project.sections.map((section) => (
                            <section key={section.key}>
                                <h2 className="mb-5 text-center text-2xl leading-tight font-bold text-secondary md:text-3xl">{section.title}</h2>
                                <p className="mb-5 text-center text-sm whitespace-pre-line md:text-lg">{section.body}</p>
                            </section>
                        ))}
                    </div>
                    <div className="h-[100px]"></div>
                </div>
            </ContainerPage>
        </>
    );
}
