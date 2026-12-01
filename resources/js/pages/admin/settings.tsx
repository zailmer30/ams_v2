import { Head, useForm } from '@inertiajs/react';
import { FormField } from '@/components/form-field';
import { FlashStatus } from '@/components/flash-status';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { useCan } from '@/lib/can';
import { show, update } from '@/routes/settings';

type SettingRow = {
    key: string;
    label: string;
    value: string;
};

export default function ApplicationSettings({
    settings,
}: {
    settings: SettingRow[];
}) {
    const can = useCan();
    const canManage = can('settings.manage');
    const form = useForm({
        settings: Object.fromEntries(
            settings.map((setting) => [setting.key, setting.value]),
        ),
    });

    function setValue(key: string, value: string): void {
        form.setData('settings', {
            ...form.data.settings,
            [key]: value,
        });
    }

    const errors = form.errors as Record<string, string | undefined>;

    return (
        <>
            <Head title="Settings" />
            <PageHeader
                title="Settings"
                subtitle="Signatory names used on reports."
                crumbs={[
                    { title: 'Administration', href: show() },
                    { title: 'Settings', href: show() },
                ]}
            />
            <div className="mx-auto w-full max-w-3xl px-4 py-6 lg:px-8">
                <FlashStatus className="mb-4 space-y-2" />
                {settings.length === 0 ? (
                    <div className="card px-4 py-8 text-center text-[13px] text-zinc-500">
                        No application settings are configured.
                    </div>
                ) : (
                    <form
                        className="card space-y-4 p-4 sm:p-5"
                        onSubmit={(event) => {
                            event.preventDefault();

                            if (!canManage) {
                                return;
                            }

                            form.put(update.url());
                        }}
                    >
                        {settings.map((setting) => (
                            <FormField
                                key={setting.key}
                                name={`settings.${setting.key}`}
                                label={setting.label}
                                error={errors[`settings.${setting.key}`]}
                            >
                                <input
                                    className="field"
                                    value={
                                        form.data.settings[setting.key] ?? ''
                                    }
                                    maxLength={255}
                                    disabled={!canManage}
                                    onChange={(event) =>
                                        setValue(
                                            setting.key,
                                            event.target.value,
                                        )
                                    }
                                />
                            </FormField>
                        ))}
                        {canManage && (
                            <div className="flex justify-end">
                                <Button
                                    type="submit"
                                    disabled={form.processing}
                                >
                                    Save settings
                                </Button>
                            </div>
                        )}
                    </form>
                )}
            </div>
        </>
    );
}

ApplicationSettings.layout = {
    breadcrumbs: [
        {
            title: 'Settings',
            href: show(),
        },
    ],
};
