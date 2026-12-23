import { useForm } from '@inertiajs/react';
import { Save, ScrollText } from 'lucide-react';
import { InputField } from '@/core/components/form/input-field';
import { SelectField } from '@/core/components/form/select-field';
import { SectionCard } from '@/core/components/section-card';
import { Button } from '@/core/components/ui/button';
import { useCan } from '@/core/hooks/use-access';
import { AuthenticatedLayout } from '@/core/layouts/authenticated-layout';

type Props = {
    values: {
        log_level: string;
        log_retention_days: number;
    };
    defaults: {
        log_level: string;
        log_retention_days: number;
    };
    levels: { value: string; label: string }[];
};

/**
 * System-wide values that would otherwise live in config files.
 *
 * Each field says what it changes and shows the default it falls back to, so an
 * empty box reads as "use the default" rather than "unset". To add a setting:
 * add a `SettingKey` case, validate and save it in `GeneralSettingsController`,
 * and add a field here.
 */
const GeneralSettings = ({ values, defaults, levels }: Props) => {
    const canUpdate = useCan('settings.update');

    const { data, setData, post, processing, errors, isDirty } = useForm({
        log_level: values.log_level,
        log_retention_days: String(values.log_retention_days),
    });

    return (
        <AuthenticatedLayout
            head="General"
            breadcrumbs={[
                { title: 'Settings', href: '/settings' },
                { title: 'General' },
            ]}
            headerAction={
                canUpdate && (
                    <Button
                        disabled={processing || !isDirty}
                        onClick={() =>
                            post('/settings/general', { preserveScroll: true })
                        }
                    >
                        <Save className="size-4.5" />
                        {processing ? 'Saving…' : 'Save changes'}
                    </Button>
                )
            }
        >
            <div className="grid gap-4 xl:grid-cols-2">
                <SectionCard
                    icon={ScrollText}
                    title="System log"
                    description="What is recorded, and how long it is kept."
                >
                    <div className="grid gap-4">
                        <SelectField
                            label="Lowest level recorded"
                            name="log_level"
                            value={data.log_level}
                            onChange={(value) => setData('log_level', value)}
                            options={levels}
                            disabled={!canUpdate}
                            error={errors.log_level}
                            helperText={`Anything below this is dropped before it is written. Default here is ${defaults.log_level}.`}
                        />

                        <InputField
                            label="Keep log entries for"
                            name="log_retention_days"
                            type="number"
                            value={data.log_retention_days}
                            onChange={(value) =>
                                setData('log_retention_days', value)
                            }
                            disabled={!canUpdate}
                            error={errors.log_retention_days}
                            helperText={`Days before an entry is pruned. Default is ${defaults.log_retention_days}.`}
                        />
                    </div>
                </SectionCard>
            </div>
        </AuthenticatedLayout>
    );
};

export default GeneralSettings;
