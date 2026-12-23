import { router } from '@inertiajs/react';
import { MousePointerClick } from 'lucide-react';
import { Button } from '@/core/components/ui/button';
import type { GuideTopic } from '../hooks/use-guide-topics';
import { TaskList } from './task-list';

export const TopicPanel = ({ topic }: { topic: GuideTopic }) => {
    const { guide, tasks } = topic;

    // The board lives under one vacancy's URL, so there is nowhere generic to
    // send "Mulai tur" — the reader is told where to find it instead.
    const reachable = !guide.match;

    return (
        <div className="space-y-6">
            <div className="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 className="text-xl font-semibold text-brand-primary">
                        {guide.title}
                    </h2>
                    <p className="mt-1 text-sm text-slate-600">
                        {guide.summary}
                    </p>
                </div>
                {reachable && (
                    <Button
                        data-tour="guide-start-tour"
                        variant="outline"
                        onClick={() => router.visit(`${guide.url}?tour=1`)}
                    >
                        <MousePointerClick className="mr-2 h-4 w-4" />
                        Mulai tur
                    </Button>
                )}
            </div>

            <section>
                <h3 className="mb-2 text-sm font-semibold tracking-wide text-slate-500 uppercase">
                    Tentang fitur ini
                </h3>
                <ul className="list-disc space-y-1.5 pl-5 text-sm text-slate-600">
                    {guide.steps.map((step) => (
                        <li key={step.title}>{step.description}</li>
                    ))}
                </ul>
                {!reachable && (
                    <p className="mt-2 text-xs text-slate-400">
                        Untuk tur interaktif, buka sebuah lowongan di Job
                        Vacancy, lalu klik ikon (?) di pojok kanan atas → Tur
                        halaman ini.
                    </p>
                )}
            </section>

            {tasks.length > 0 && (
                <section>
                    <h3 className="mb-2 text-sm font-semibold tracking-wide text-slate-500 uppercase">
                        Langkah-langkah
                    </h3>
                    <TaskList tasks={tasks} />
                </section>
            )}
        </div>
    );
};
