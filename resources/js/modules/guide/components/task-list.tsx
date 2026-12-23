import type { GuideTask } from '@/core/guide/types';

export const TaskList = ({ tasks }: { tasks: GuideTask[] }) => (
    <div className="space-y-4">
        {tasks.map((task) => (
            <div
                key={task.title}
                className="rounded-md border border-slate-200 bg-white p-5"
            >
                <h3 className="font-semibold text-brand-primary">
                    {task.title}
                </h3>
                {task.note && (
                    <p className="mt-1 text-sm text-slate-600">{task.note}</p>
                )}
                <ol className="mt-3 list-decimal space-y-1.5 pl-5 text-sm text-slate-600">
                    {task.steps.map((step) => (
                        <li key={step}>{step}</li>
                    ))}
                </ol>
            </div>
        ))}
    </div>
);
