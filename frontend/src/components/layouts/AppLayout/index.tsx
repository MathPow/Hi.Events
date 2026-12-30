import React, {useEffect, useRef, useState} from "react";
import {Outlet, useLocation} from "react-router";
import {t} from "@lingui/macro";
import {Helmet} from "react-helmet-async";
import classNames from "classnames";
import classes from './AppLayout.module.scss';
import {Topbar} from "./Topbar";
import {Sidebar} from "./Sidebar";
import {BreadcrumbItem, MobilePrimaryAction, NavContext, NavItem} from "./types.ts";
import {MobileNav} from "./MobileNav";
import {adminIcon} from "./NavParts";
import ImpersonationBanner from "../../common/ImpersonationBanner";
import {InstallAppPrompt} from "../../common/InstallAppPrompt";
import {useDehorsAppTheme} from "../../../hooks/useDehorsAppTheme.ts";
import {PageStatusProvider} from "./PageStatus.tsx";
import {isPageRefreshHeld, PAGE_REFRESH_EVENT} from "./pageRefresh.ts";
import {IconCheck} from "@tabler/icons-react";
import {useMediaQuery} from "@mantine/hooks";

interface AppLayoutProps {
    navItems: NavItem[];
    breadcrumbItems: BreadcrumbItem[];
    entityType: 'event' | 'organizer';
    navContext?: NavContext;
    // Next to the breadcrumbs, on phones too (the draft status).
    topBarContent?: React.ReactNode;
    // Right of the top bar, desktop only (create, share…).
    topBarActions?: React.ReactNode;
    sidebarFooter?: React.ReactNode;
    // Extra tiles of the phone menu, after the pages.
    mobileMenuItems?: NavItem[];
    mobileMenuGrouped?: boolean;
    mobilePrimaryAction?: MobilePrimaryAction;
}

const COLLAPSED_STORAGE_KEY = 'dehors-nav-collapsed';
// Half a laptop screen: the open sidebar would leave the page too little room, so it starts folded.
const NARROW_WINDOW = '(max-width: 1099px)';
// A bit longer than the sidebar's folding (Sidebar.module.scss, nav.$fold-duration).
const FOLD_ANIMATION_MS = 400;
// How long a page freshly changed by the assistant stays highlighted.
const REFRESH_FLASH_MS = 2200;

// The sidebar entry for the current page, so the breadcrumbs can end with where the user is.
const findCurrentNavItem = (navItems: NavItem[], pathname: string): NavItem | undefined => {
    const segments = pathname.split('/');

    return navItems.find((item) => {
        if (!item.link || item.link.startsWith('/') || item.external) {
            return false;
        }
        const isInPath = segments.includes(item.link);
        return item.isActive ? item.isActive(isInPath) : isInPath;
    });
};

const AppLayout: React.FC<AppLayoutProps> = ({
                                                 navItems,
                                                 breadcrumbItems,
                                                 entityType,
                                                 navContext,
                                                 topBarContent = null,
                                                 topBarActions = null,
                                                 sidebarFooter = null,
                                                 mobileMenuItems = [],
                                                 mobileMenuGrouped = false,
                                                 mobilePrimaryAction,
                                             }) => {
    useDehorsAppTheme();
    const location = useLocation();
    const currentNavItem = findCurrentNavItem(navItems, location.pathname);
    // The page may add a detail to its name (« Paramètres / Organisation »); a page outside the sidebar
    // (« Mon profil ») gives its name that way.
    const currentPageName = currentNavItem?.crumbLabel ?? currentNavItem?.label;
    const breadcrumbsWithCurrentPage = (detail: string | null) => currentNavItem
        ? [...breadcrumbItems, {content: detail ? `${currentPageName} / ${detail}` : currentPageName}]
        : (detail ? [...breadcrumbItems, {content: detail}] : breadcrumbItems);
    const isNarrow = !!useMediaQuery(NARROW_WINDOW);
    const [collapsedByChoice, setCollapsedByChoice] = useState(false);
    // Opened by hand in a narrow window: not remembered, the choice of the wide window stays.
    const [openedInNarrow, setOpenedInNarrow] = useState(false);
    const collapsed = isNarrow ? !openedInNarrow : collapsedByChoice;
    const navOverPage = isNarrow && openedInNarrow;
    // Only a click animates the sidebar: the choice read at load applies at once.
    const [navAnimating, setNavAnimating] = useState(false);
    const navAnimationTimer = useRef<number | undefined>(undefined);
    const [topBarShadow, setTopBarShadow] = useState<boolean>(false);
    // Bumped when the assistant changed something: the page starts again from the fresh data.
    const [pageRevision, setPageRevision] = useState(0);
    const [refreshed, setRefreshed] = useState(false);
    const refreshedTimer = useRef<number>();

    const helpItem: NavItem = {
        label: t`Help center`,
        iconSrc: adminIcon('aide'),
        tileIconSrc: adminIcon('aide-22'),
        link: '/help',
    };

    // Read after the first render: the server does not know the choice.
    useEffect(() => {
        try {
            setCollapsedByChoice(localStorage.getItem(COLLAPSED_STORAGE_KEY) === '1');
        } catch {
            // localStorage unavailable
        }
    }, []);

    useEffect(() => () => window.clearTimeout(navAnimationTimer.current), []);

    // Over the page, the menu gives way as soon as another page opens.
    useEffect(() => setOpenedInNarrow(false), [location.pathname, isNarrow]);

    useEffect(() => {
        if (!navOverPage) {
            return;
        }
        const closeOnEscape = (event: KeyboardEvent) => event.key === 'Escape' && setOpenedInNarrow(false);
        window.addEventListener('keydown', closeOnEscape);
        return () => window.removeEventListener('keydown', closeOnEscape);
    }, [navOverPage]);

    // The assistant's field sits outside this layout, in the middle of the page's column.
    useEffect(() => {
        const {style} = document.documentElement;
        style.setProperty('--assistant-left', collapsed || navOverPage ? '7rem' : '17.5rem');
        return () => {
            style.removeProperty('--assistant-left');
        };
    }, [collapsed, navOverPage]);

    useEffect(() => {
        const refresh = () => {
            if (!isPageRefreshHeld()) {
                setPageRevision((revision) => revision + 1);
                // The fresh page fades in with a glow and a « Updated » pill, so the change is seen.
                setRefreshed(true);
                window.clearTimeout(refreshedTimer.current);
                refreshedTimer.current = window.setTimeout(() => setRefreshed(false), REFRESH_FLASH_MS);
            }
        };
        window.addEventListener(PAGE_REFRESH_EVENT, refresh);
        return () => {
            window.removeEventListener(PAGE_REFRESH_EVENT, refresh);
            window.clearTimeout(refreshedTimer.current);
        };
    }, []);

    const toggleCollapsed = () => {
        if (!window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) {
            setNavAnimating(true);
            window.clearTimeout(navAnimationTimer.current);
            navAnimationTimer.current = window.setTimeout(() => setNavAnimating(false), FOLD_ANIMATION_MS);
        }
        if (isNarrow) {
            setOpenedInNarrow((current) => !current);
            return;
        }
        setCollapsedByChoice((current) => {
            try {
                localStorage.setItem(COLLAPSED_STORAGE_KEY, current ? '0' : '1');
            } catch {
                // localStorage unavailable
            }
            return !current;
        });
    };

    useEffect(() => {
        const mainElement = document.getElementById('app-manage-main');
        if (mainElement) {
            const handleScroll = () => {
                setTopBarShadow(mainElement.scrollTop > 10);
            };
            mainElement.addEventListener('scroll', handleScroll);
            return () => mainElement.removeEventListener('scroll', handleScroll);
        }
    }, []);

    return (
        <>
            {/* Only the back office is installable: an attendee saving an event page keeps a plain bookmark. */}
            <Helmet>
                <link rel="manifest" href="/site.webmanifest"/>
                <meta name="mobile-web-app-capable" content="yes"/>
                <meta name="apple-mobile-web-app-capable" content="yes"/>
                <meta name="apple-mobile-web-app-title" content="DEHORS"/>
                <meta name="apple-mobile-web-app-status-bar-style" content="default"/>
            </Helmet>
            <ImpersonationBanner/>
            <div id={`${entityType}-manage-container`}
                 className={classNames(classes.container, {
                     [classes.collapsed]: collapsed,
                     [classes.navOverPage]: navOverPage,
                     [classes.withPrimaryAction]: !!mobilePrimaryAction,
                 })}
                 data-nav-animating={navAnimating || undefined}>
                <PageStatusProvider render={(status) => (
                    <Topbar
                        topBarShadow={topBarShadow}
                        breadcrumbItems={breadcrumbsWithCurrentPage(status.detail)}
                        topBarContent={topBarContent}
                        saveStatus={status.save}
                        actions={topBarActions}
                    />
                )}>
                    <div className={classes.main} id={'app-manage-main'} data-refreshed={refreshed || undefined}>
                        <Outlet key={pageRevision}/>
                    </div>
                    {refreshed && (
                        <div key={pageRevision} className={classes.refreshedPill} role="status">
                            <IconCheck size={16} stroke={2.5}/>
                            {t`Updated by the assistant`}
                        </div>
                    )}
                </PageStatusProvider>

                {navOverPage && <div className={classes.navVeil} onClick={toggleCollapsed} aria-hidden/>}
                <Sidebar
                    collapsed={collapsed}
                    onToggleCollapsed={toggleCollapsed}
                    navItems={navItems}
                    bottomItems={[helpItem]}
                    context={navContext}
                    sidebarFooter={sidebarFooter}
                />

                <MobileNav
                    navItems={navItems}
                    menuItems={[helpItem, ...mobileMenuItems]}
                    currentNavItem={currentNavItem}
                    context={navContext}
                    menuFooter={sidebarFooter}
                    primaryAction={mobilePrimaryAction}
                    groupedMenu={mobileMenuGrouped}
                />

                <InstallAppPrompt/>
            </div>
        </>
    );
};

export default AppLayout;
