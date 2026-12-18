import { Link, usePage } from '@inertiajs/react';
import { LayoutGrid, Package, PackageSearch, Store, Tags } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as adminCategories } from '@/routes/admin/categories';
import { index as catalogIndex } from '@/routes/products';
import { register as sellerRegister } from '@/routes/seller';
import { index as sellerProducts } from '@/routes/seller/products';
import type { Auth, NavItem } from '@/types';

function mainNavItems(auth: Auth): NavItem[] {
    if (auth.user === null) {
        return [
            {
                title: 'Katalog',
                href: catalogIndex(),
                icon: PackageSearch,
            },
        ];
    }

    const items: NavItem[] = [
        {
            title: 'Dashboard',
            href: dashboard(),
            icon: LayoutGrid,
        },
        {
            title: 'Katalog',
            href: catalogIndex(),
            icon: PackageSearch,
        },
        auth.isSeller
            ? {
                  title: 'Produk Saya',
                  href: sellerProducts(),
                  icon: Package,
              }
            : {
                  title: 'Jual di SITANI',
                  href: sellerRegister(),
                  icon: Store,
              },
    ];

    if (auth.isAdmin) {
        items.push({
            title: 'Kategori',
            href: adminCategories(),
            icon: Tags,
        });
    }

    return items;
}

export function AppSidebar() {
    const { auth } = usePage<{ auth: Auth }>().props;

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link
                                href={auth.user ? dashboard() : catalogIndex()}
                                prefetch
                            >
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems(auth)} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
