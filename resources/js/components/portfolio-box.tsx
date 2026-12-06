import type { ProjectCard } from '@/types/public';
import { Link } from '@inertiajs/react';
import { Eye, Github, Info } from 'lucide-react';
import Technologies from './technologies';

const PortfolioBox = ({ data }: { data: ProjectCard }) => {
    const { slug, title, technologies, cover, github_url, demo_url, has_detail_page } = data;

    return (
        <div className="rounded-xl border border-teal-50 p-4 text-center">
            <h3 className="mb-1 text-xl">{title}</h3>
            <div className="mb-5 flex gap-3">
                {technologies.map((technology) => (
                    <Technologies key={technology.slug} data={technology} />
                ))}
            </div>
            {cover && (
                <img
                    src={cover.url}
                    width={200}
                    height={200}
                    loading="lazy"
                    className="mb-5 h-auto w-full rounded-2xl md:w-[200px]"
                    alt={cover.alt ?? title}
                />
            )}
            <div className="flex justify-center rounded-lg text-lg" role="group">
                {github_url && (
                    <div className="group relative flex justify-center">
                        <a
                            href={github_url}
                            target="_blank"
                            rel="noopener noreferrer"
                            className={`bg-slate-500 p-2 transition duration-150 hover:bg-slate-500/80 ${demo_url && !has_detail_page ? 'rounded-lg' : 'rounded-l-lg'}`}
                        >
                            <Github />
                        </a>
                        <span className="absolute top-10 scale-0 rounded bg-gray-800 p-2 text-xs text-white transition-all group-hover:scale-100">
                            Código fuente
                        </span>
                    </div>
                )}
                {has_detail_page && (
                    <div className="group relative flex justify-center">
                        <Link
                            href={`/project/${slug}`}
                            className={`bg-secondary p-2 transition duration-150 hover:bg-secondary/80 ${!github_url ? 'rounded-l-lg' : ''} ${!demo_url ? 'rounded-r-lg' : ''}`}
                        >
                            <Info />
                        </Link>
                        <span className="absolute top-10 scale-0 rounded bg-gray-800 p-2 text-xs text-white transition-all group-hover:scale-100">
                            Ver más
                        </span>
                    </div>
                )}
                {demo_url && (
                    <div className="group relative flex justify-center">
                        <a
                            href={demo_url}
                            target="_blank"
                            rel="noopener noreferrer"
                            className={`rounded-r-lg bg-tertiary p-2 transition duration-150 hover:bg-tertiary/80 ${!has_detail_page && !github_url ? 'rounded-l-lg' : ''}`}
                        >
                            <Eye />
                        </a>
                        <span className="absolute top-10 scale-0 rounded bg-gray-800 p-2 text-xs text-white transition-all group-hover:scale-100">
                            Ver web
                        </span>
                    </div>
                )}
            </div>
        </div>
    );
};

export default PortfolioBox;
