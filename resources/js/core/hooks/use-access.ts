import { usePage } from '@inertiajs/react';

/**
 * One sidebar entry, as the module itself declares it (`Module::navigation()`).
 * `icon` is a Lucide component *name*, resolved in `use-navigation`.
 */
export type NavEntry = {
    key: string;
    title: string;
    url: string;
    icon: string;
    group: string;
};

export type Access = {
    permissions: string[];
    modules: string[];

    // ⚠️ Sent by the server rather than restated in the frontend, so a new
    // module cannot ship complete and still be invisible — see use-navigation.
    navigation: NavEntry[];
};

export function useAccess(): Access {
    const { access } = usePage<{ access: Access }>().props;

    return {
        permissions: access?.permissions ?? [],
        modules: access?.modules ?? [],
        navigation: access?.navigation ?? [],
    };
}

export function useCan(permission: string): boolean {
    return useAccess().permissions.includes(permission);
}

export function useCanAccessModule(module: string): boolean {
    return useAccess().modules.includes(module);
}
