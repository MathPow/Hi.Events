import {Container, Title, Stack, Card, Text, Group, Button, Badge, Skeleton, Select, Switch} from "@mantine/core";
import {t} from "@lingui/macro";
import {useParams, useNavigate} from "react-router";
import {useGetAdminAccount} from "../../../../../queries/useGetAdminAccount";
import {useGetAllConfigurations} from "../../../../../queries/useGetAllConfigurations";
import {useGetMessagingTiers} from "../../../../../queries/useGetMessagingTiers";
import {useAssignConfiguration} from "../../../../../mutations/useAssignConfiguration";
import {useUpdateAccountMessagingTier} from "../../../../../mutations/useUpdateAccountMessagingTier";
import {useUpdateAccountTrustSettings} from "../../../../../mutations/useUpdateAccountTrustSettings";
import {UpdateAccountTrustSettingsRequest} from "../../../../../api/admin.client";
import {IconArrowLeft, IconCalendar, IconWorld, IconEdit, IconBuildingBank, IconUsers, IconShieldCheck} from "@tabler/icons-react";
import {useState} from "react";
import {EditAccountVatSettingsModal} from "../../../../modals/EditAccountVatSettingsModal";
import {showSuccess, showError} from "../../../../../utilites/notifications";
import {getCurrencySymbol} from "../../../../../utilites/currency";
import classes from "./AccountDetail.module.scss";
import {AccountFeature} from "../../../../../types.ts";


// The features still in trial, each opened account by account (Admin → account).
const trialFeatures = (): { feature: AccountFeature, label: string, description: string }[] => [
    {
        feature: 'COURSES',
        label: t`Routes`,
        description: t`The route maker and the GPX files of the events: participants download them from their ticket.`,
    },
    {
        feature: 'LIVE_TRACKING',
        label: t`Live tracking`,
        description: t`Participants share their Garmin LiveTrack from their ticket, and the organizer follows them on the course.`,
    },
];

const AccountDetail = () => {
    const {accountId} = useParams();
    const navigate = useNavigate();
    const {data: accountData, isLoading} = useGetAdminAccount(accountId);
    const {data: configurationsData} = useGetAllConfigurations();
    const {data: messagingTiersData} = useGetMessagingTiers();
    const assignConfigMutation = useAssignConfiguration(accountId!);
    const updateTierMutation = useUpdateAccountMessagingTier(accountId!);
    const updateTrustMutation = useUpdateAccountTrustSettings(accountId!);
    const [showVatModal, setShowVatModal] = useState(false);

    const account = accountData?.data;
    const configurations = configurationsData?.data || [];
    const messagingTiers = messagingTiersData?.data || [];

    const formatDate = (dateString?: string) => {
        if (!dateString) return '-';
        const date = new Date(dateString);
        return date.toLocaleDateString();
    };

    const handleConfigurationChange = (value: string | null) => {
        if (!value) return;

        assignConfigMutation.mutate(
            {configuration_id: parseInt(value, 10)},
            {
                onSuccess: () => showSuccess(t`Configuration assigned successfully`),
                onError: () => showError(t`Failed to assign configuration`),
            }
        );
    };

    const handleMessagingTierChange = (value: string | null) => {
        if (!value) return;

        updateTierMutation.mutate(parseInt(value, 10), {
            onSuccess: () => showSuccess(t`Messaging tier updated successfully`),
            onError: () => showError(t`Failed to update messaging tier`),
        });
    };

    const handleTrustSettingChange = (settings: UpdateAccountTrustSettingsRequest) => {
        updateTrustMutation.mutate(settings, {
            onSuccess: () => showSuccess(t`Account updated`),
            onError: (error: any) => showError(
                error?.response?.data?.errors?.suspended?.[0]
                || error?.response?.data?.message
                || t`Failed to update account`
            ),
        });
    };

    const getTierBadgeColor = (tierName?: string) => {
        if (!tierName) return 'gray';
        const name = tierName.toLowerCase();
        if (name.includes('premium')) return 'green';
        if (name.includes('trusted')) return 'blue';
        return 'gray';
    };

    const getSelectedTierDetails = () => {
        const selectedTierId = account?.messaging_tier?.id;
        if (!selectedTierId) return null;
        return messagingTiers.find(tier => tier.id === selectedTierId);
    };

    if (isLoading) {
        return (
            <Container size="xl" px={{base: 0, sm: 'xl'}} py="xl">
                <Stack gap="lg">
                    <Skeleton height={40} width={200} />
                    <Skeleton height={200} radius="md" />
                    <Skeleton height={150} radius="md" />
                    <Skeleton height={150} radius="md" />
                </Stack>
            </Container>
        );
    }

    if (!account) {
        return (
            <Container size="xl" px={{base: 0, sm: 'xl'}} py="xl">
                <Text c="dimmed">{t`Account not found`}</Text>
            </Container>
        );
    }

    const configOptions = configurations.map((config) => ({
        value: String(config.id),
        label: config.is_system_default ? `${config.name} (${t`Default`})` : config.name,
    }));

    const tierOptions = messagingTiers.map((tier) => ({
        value: String(tier.id),
        label: tier.name,
    }));

    const selectedTierDetails = getSelectedTierDetails();

    return (
        <>
            <Container size="xl" px={{base: 0, sm: 'xl'}} py="xl">
                <Stack gap="lg">
                    <Group>
                        <Button
                            variant="subtle"
                            leftSection={<IconArrowLeft size={16} />}
                            onClick={() => navigate('/admin/accounts')}
                        >
                            {t`Back to Accounts`}
                        </Button>
                    </Group>

                    <Group gap="sm">
                        <Title order={1}>{account.name}</Title>
                        {account.suspended_at && (
                            <Badge color="red" size="lg">{t`Suspended`}</Badge>
                        )}
                    </Group>

                    <Card className={classes.accountCard}>
                        <Stack gap="md">
                            <Group justify="space-between">
                                <Text size="lg" fw={600}>{t`Account Information`}</Text>
                            </Group>

                            <div className={classes.infoGrid}>
                                <div className={classes.infoItem}>
                                    <Text size="xs" c="dimmed">{t`Email`}</Text>
                                    <Text size="sm">{account.email}</Text>
                                </div>
                                <div className={classes.infoItem}>
                                    <Text size="xs" c="dimmed">{t`Created`}</Text>
                                    <Group gap="xs">
                                        <IconCalendar size={14} />
                                        <Text size="sm">{formatDate(account.created_at)}</Text>
                                    </Group>
                                </div>
                                {account.timezone && (
                                    <div className={classes.infoItem}>
                                        <Text size="xs" c="dimmed">{t`Timezone`}</Text>
                                        <Group gap="xs">
                                            <IconWorld size={14} />
                                            <Text size="sm">{account.timezone}</Text>
                                        </Group>
                                    </div>
                                )}
                                {account.currency_code && (
                                    <div className={classes.infoItem}>
                                        <Text size="xs" c="dimmed">{t`Currency`}</Text>
                                        <Badge variant="light">{account.currency_code}</Badge>
                                    </div>
                                )}
                            </div>

                            <div className={classes.statsGrid}>
                                <div className={classes.statItem}>
                                    <IconBuildingBank size={24} />
                                    <Stack gap={2}>
                                        <Text size="xs" c="dimmed">{t`Events`}</Text>
                                        <Text size="xl" fw={600}>{account.events_count}</Text>
                                    </Stack>
                                </div>
                                <div className={classes.statItem}>
                                    <IconUsers size={24} />
                                    <Stack gap={2}>
                                        <Text size="xs" c="dimmed">{t`Users`}</Text>
                                        <Text size="xl" fw={600}>{account.users_count}</Text>
                                    </Stack>
                                </div>
                            </div>
                        </Stack>
                    </Card>

                    <Card className={classes.accountCard}>
                        <Stack gap="md">
                            <Group gap="xs">
                                <IconShieldCheck size={20}/>
                                <Text size="lg" fw={600}>{t`Trust and safety`}</Text>
                            </Group>

                            <Switch
                                checked={account.platform_payments_allowed}
                                onChange={(event) => handleTrustSettingChange({platform_payments_allowed: event.currentTarget.checked})}
                                disabled={updateTrustMutation.isPending}
                                label={t`Accept payments on the platform's Stripe account`}
                                description={t`Without its own connected Stripe account, this account's ticket sales are charged to the platform's Stripe account, and the platform must pay the organizer back. Only turn this on for organizers you know.`}
                            />

                            <Switch
                                checked={account.donation_receipts_allowed}
                                onChange={(event) => handleTrustSettingChange({donation_receipts_allowed: event.currentTarget.checked})}
                                disabled={updateTrustMutation.isPending}
                                label={t`Issue official donation receipts`}
                                description={t`Lets this account issue official tax receipts under the charity registration number it entered. Check that the number belongs to this organizer before turning this on.`}
                            />

                            <Switch
                                checked={account.day_licence_allowed}
                                onChange={(event) => handleTrustSettingChange({day_licence_allowed: event.currentTarget.checked})}
                                disabled={updateTrustMutation.isPending}
                                label={t`Sell the Athlétisme Québec day licence`}
                                description={t`Lets this account turn on the $5 day licence on its sanctioned events. Each participant then pays it at checkout, and the money goes to the platform to be remitted to Athlétisme Québec.`}
                            />

                            <Text size="sm" fw={600} mt="xs">{t`Features in trial`}</Text>
                            {account.features_for_all_accounts && (
                                <Text size="sm" c="dimmed">{t`On this server, every account already has every feature in trial.`}</Text>
                            )}
                            {trialFeatures().map(({feature, label, description}) => (
                                <Switch
                                    key={feature}
                                    checked={account.features?.includes(feature) ?? false}
                                    onChange={(event) => handleTrustSettingChange({
                                        features: event.currentTarget.checked
                                            ? [...(account.features ?? []).filter((f) => f !== feature), feature]
                                            : (account.features ?? []).filter((f) => f !== feature),
                                    })}
                                    disabled={updateTrustMutation.isPending}
                                    label={label}
                                    description={description}
                                />
                            ))}

                            <Switch
                                color="red"
                                checked={!!account.suspended_at}
                                onChange={(event) => handleTrustSettingChange({suspended: event.currentTarget.checked})}
                                disabled={updateTrustMutation.isPending}
                                label={account.suspended_at
                                    ? t`Suspended since ${formatDate(account.suspended_at)}`
                                    : t`Suspend account`}
                                description={t`Blocks sign-in and takes the account's events and organizer pages offline. Nothing is deleted: lifting the suspension restores everything.`}
                            />
                        </Stack>
                    </Card>

                    <Card className={classes.accountCard}>
                        <Stack gap="md">
                            <Text size="lg" fw={600}>{t`Application Fees Configuration`}</Text>

                            <Select
                                label={t`Assigned Configuration`}
                                description={t`Select which fee configuration applies to this account. Fixed fees are converted to the order currency at checkout.`}
                                data={configOptions}
                                value={account.configuration?.id ? String(account.configuration.id) : null}
                                onChange={handleConfigurationChange}
                                placeholder={t`Select a configuration`}
                                disabled={assignConfigMutation.isPending}
                            />

                            {account.configuration && (
                                <div className={classes.infoGrid}>
                                    <div className={classes.infoItem}>
                                        <Text size="xs" c="dimmed">{t`Fixed Fee`}</Text>
                                        <Text size="sm" fw={500}>
                                            {getCurrencySymbol(account.configuration.application_fees?.currency || 'USD')}
                                            {account.configuration.application_fees?.fixed || 0} {account.configuration.application_fees?.currency || 'USD'}
                                        </Text>
                                    </div>
                                    <div className={classes.infoItem}>
                                        <Text size="xs" c="dimmed">{t`Percentage Fee`}</Text>
                                        <Text size="sm" fw={500}>
                                            {account.configuration.application_fees?.percentage || 0}%
                                        </Text>
                                    </div>
                                </div>
                            )}

                            <Text size="xs" c="dimmed">
                                {t`To edit configurations, go to the Configurations section in the admin menu.`}
                            </Text>
                        </Stack>
                    </Card>

                    <Card className={classes.accountCard}>
                        <Stack gap="md">
                            <Group justify="space-between">
                                <Text size="lg" fw={600}>{t`Messaging Tier`}</Text>
                                {account.messaging_tier && (
                                    <Badge color={getTierBadgeColor(account.messaging_tier.name)}>
                                        {account.messaging_tier.name}
                                    </Badge>
                                )}
                            </Group>

                            <Select
                                label={t`Assigned Tier`}
                                description={t`Select the messaging tier for this account. This controls message limits and link permissions.`}
                                data={tierOptions}
                                value={account.messaging_tier?.id ? String(account.messaging_tier.id) : null}
                                onChange={handleMessagingTierChange}
                                placeholder={t`Select a tier`}
                                disabled={updateTierMutation.isPending}
                            />

                            {selectedTierDetails && (
                                <div className={classes.infoGrid}>
                                    <div className={classes.infoItem}>
                                        <Text size="xs" c="dimmed">{t`Max Messages / 24h`}</Text>
                                        <Text size="sm" fw={500}>
                                            {selectedTierDetails.max_messages_per_24h}
                                        </Text>
                                    </div>
                                    <div className={classes.infoItem}>
                                        <Text size="xs" c="dimmed">{t`Max Recipients / Message`}</Text>
                                        <Text size="sm" fw={500}>
                                            {selectedTierDetails.max_recipients_per_message}
                                        </Text>
                                    </div>
                                    <div className={classes.infoItem}>
                                        <Text size="xs" c="dimmed">{t`Links Allowed`}</Text>
                                        <Badge color={selectedTierDetails.links_allowed ? 'green' : 'gray'}>
                                            {selectedTierDetails.links_allowed ? t`Yes` : t`No`}
                                        </Badge>
                                    </div>
                                </div>
                            )}
                        </Stack>
                    </Card>

                    <Card className={classes.accountCard}>
                        <Stack gap="md">
                            <Group justify="space-between">
                                <Text size="lg" fw={600}>{t`VAT Settings`}</Text>
                                <Button
                                    variant="light"
                                    size="xs"
                                    leftSection={<IconEdit size={14} />}
                                    onClick={() => setShowVatModal(true)}
                                >
                                    {t`Edit`}
                                </Button>
                            </Group>

                            {account.vat_setting ? (
                                <div className={classes.infoGrid}>
                                    <div className={classes.infoItem}>
                                        <Text size="xs" c="dimmed">{t`VAT Registered`}</Text>
                                        <Badge color={account.vat_setting.vat_registered ? 'green' : 'gray'}>
                                            {account.vat_setting.vat_registered ? t`Yes` : t`No`}
                                        </Badge>
                                    </div>
                                    {account.vat_setting.vat_registered && (
                                        <>
                                            <div className={classes.infoItem}>
                                                <Text size="xs" c="dimmed">{t`VAT Number`}</Text>
                                                <Text size="sm">{account.vat_setting.vat_number || '-'}</Text>
                                            </div>
                                            <div className={classes.infoItem}>
                                                <Text size="xs" c="dimmed">{t`Validated`}</Text>
                                                <Badge color={account.vat_setting.vat_validated ? 'green' : 'red'}>
                                                    {account.vat_setting.vat_validated ? t`Valid` : t`Invalid`}
                                                </Badge>
                                            </div>
                                            {account.vat_setting.business_name && (
                                                <div className={classes.infoItem}>
                                                    <Text size="xs" c="dimmed">{t`Business Name`}</Text>
                                                    <Text size="sm">{account.vat_setting.business_name}</Text>
                                                </div>
                                            )}
                                            {account.vat_setting.vat_country_code && (
                                                <div className={classes.infoItem}>
                                                    <Text size="xs" c="dimmed">{t`VAT Country`}</Text>
                                                    <Text size="sm">{account.vat_setting.vat_country_code}</Text>
                                                </div>
                                            )}
                                        </>
                                    )}
                                </div>
                            ) : (
                                <Text size="sm" c="dimmed">{t`No VAT settings configured`}</Text>
                            )}
                        </Stack>
                    </Card>

                    {account.users && account.users.length > 0 && (
                        <Card className={classes.accountCard}>
                            <Stack gap="md">
                                <Text size="lg" fw={600}>{t`Users`}</Text>
                                <div className={classes.usersList}>
                                    {account.users.map((user) => (
                                        <div key={user.id} className={classes.userItem}>
                                            <div>
                                                <Text size="sm" fw={500}>
                                                    {user.first_name} {user.last_name}
                                                </Text>
                                                <Text size="xs" c="dimmed">{user.email}</Text>
                                            </div>
                                            <Badge size="sm">{user.role}</Badge>
                                        </div>
                                    ))}
                                </div>
                            </Stack>
                        </Card>
                    )}
                </Stack>
            </Container>

            {showVatModal && (
                <EditAccountVatSettingsModal
                    accountId={accountId!}
                    vatSetting={account.vat_setting}
                    onClose={() => setShowVatModal(false)}
                />
            )}
        </>
    );
};

export default AccountDetail;
