<?php

use HiEvents\Http\Actions\Accounts\CreateAccountAction;
use HiEvents\Http\Actions\Accounts\GetAccountAction;
use HiEvents\Http\Actions\Accounts\Stripe\CreateStripeConnectAccountAction;
use HiEvents\Http\Actions\Accounts\Stripe\GetStripeConnectAccountsAction;
use HiEvents\Http\Actions\Accounts\UpdateAccountAction;
use HiEvents\Http\Actions\Accounts\UpdateAccountEventTypesAction;
use HiEvents\Http\Actions\Accounts\Vat\GetAccountVatSettingAction;
use HiEvents\Http\Actions\Accounts\Vat\UpsertAccountVatSettingAction;
use HiEvents\Http\Actions\Affiliates\CreateAffiliateAction;
use HiEvents\Http\Actions\Affiliates\DeleteAffiliateAction;
use HiEvents\Http\Actions\Affiliates\ExportAffiliatesAction;
use HiEvents\Http\Actions\Affiliates\GetAffiliateAction;
use HiEvents\Http\Actions\Affiliates\GetAffiliatePartnerPagePublicAction;
use HiEvents\Http\Actions\Affiliates\GetAffiliatesAction;
use HiEvents\Http\Actions\Affiliates\UpdateAffiliateAction;
use HiEvents\Http\Actions\Attendees\CheckInAttendeeAction;
use HiEvents\Http\Actions\Attendees\CreateAttendeeAction;
use HiEvents\Http\Actions\Attendees\EditAttendeeAction;
use HiEvents\Http\Actions\Attendees\ExportAttendeesAction;
use HiEvents\Http\Actions\Attendees\GetAttendeeAction;
use HiEvents\Http\Actions\Attendees\GetAttendeeActionPublic;
use HiEvents\Http\Actions\Attendees\GetAttendeesAction;
use HiEvents\Http\Actions\Attendees\PartialEditAttendeeAction;
use HiEvents\Http\Actions\Attendees\ResendAttendeeTicketAction;
use HiEvents\Http\Actions\Assistant\AssistantTurnAction;
use HiEvents\Http\Actions\Assistant\GetAssistantAction;
use HiEvents\Http\Actions\Auth\AcceptInvitationAction;
use HiEvents\Http\Actions\Auth\ForgotPasswordAction;
use HiEvents\Http\Actions\Auth\GetRegistrationInviteAction;
use HiEvents\Http\Actions\Auth\GetUserInvitationAction;
use HiEvents\Http\Actions\Auth\LoginAction;
use HiEvents\Http\Actions\Auth\LogoutAction;
use HiEvents\Http\Actions\Auth\SwitchAccountAction;
use HiEvents\Http\Actions\Auth\RefreshTokenAction;
use HiEvents\Http\Actions\Auth\ResetPasswordAction;
use HiEvents\Http\Actions\Auth\ValidateResetPasswordTokenAction;
use HiEvents\Http\Actions\CapacityAssignments\CreateCapacityAssignmentAction;
use HiEvents\Http\Actions\CapacityAssignments\DeleteCapacityAssignmentAction;
use HiEvents\Http\Actions\CapacityAssignments\GetCapacityAssignmentAction;
use HiEvents\Http\Actions\CapacityAssignments\GetCapacityAssignmentsAction;
use HiEvents\Http\Actions\CapacityAssignments\UpdateCapacityAssignmentAction;
use HiEvents\Http\Actions\CheckInLists\CreateCheckInListAction;
use HiEvents\Http\Actions\CheckInLists\DeleteCheckInListAction;
use HiEvents\Http\Actions\CheckInLists\GetCheckInListAction;
use HiEvents\Http\Actions\CheckInLists\GetCheckInListsAction;
use HiEvents\Http\Actions\CheckInLists\Public\CreateAttendeeCheckInPublicAction;
use HiEvents\Http\Actions\CheckInLists\Public\CreateDoorSalePublicAction;
use HiEvents\Http\Actions\CheckInLists\Public\GetDoorSaleProductsPublicAction;
use HiEvents\Http\Actions\CheckInLists\Public\DeleteAttendeeCheckInPublicAction;
use HiEvents\Http\Actions\CheckInLists\Public\GetCheckInListAttendeePublicAction;
use HiEvents\Http\Actions\CheckInLists\Public\GetCheckInListAttendeesPublicAction;
use HiEvents\Http\Actions\CheckInLists\Public\GetCheckInListPublicAction;
use HiEvents\Http\Actions\CheckInLists\UpdateCheckInListAction;
use HiEvents\Http\Actions\Common\GetColorThemesAction;
use HiEvents\Http\Actions\Common\Webhooks\StripeIncomingWebhookAction;
use HiEvents\Http\Actions\Events\CreateEventAction;
use HiEvents\Http\Actions\Events\DuplicateEventAction;
use HiEvents\Http\Actions\Events\GetEventAction;
use HiEvents\Http\Actions\Events\GetEventMapLocationPublicAction;
use HiEvents\Http\Actions\Events\GetEventPublicAction;
use HiEvents\Http\Actions\Events\GetEventsAction;
use HiEvents\Http\Actions\Events\GetOrganizerEventsPublicAction;
use HiEvents\Http\Actions\Events\GetUpcomingEventsPublicAction;
use HiEvents\Http\Actions\Events\RepeatEventAction;
use HiEvents\Http\Actions\EventChange\CancelEventAction;
use HiEvents\Http\Actions\EventChange\GetEventChangeStatusAction;
use HiEvents\Http\Actions\EventChange\PostponeEventAction;
use HiEvents\Http\Actions\EventChange\Public\GetRefundRequestPublicAction;
use HiEvents\Http\Actions\EventChange\Public\SubmitRefundRequestPublicAction;
use HiEvents\Http\Actions\Events\Images\CreateEventImageAction;
use HiEvents\Http\Actions\Events\Images\DeleteEventImageAction;
use HiEvents\Http\Actions\Events\Images\ReorderEventGalleryAction;
use HiEvents\Http\Actions\Events\Images\GetEventImagesAction;
use HiEvents\Http\Actions\Events\Stats\GetEventStatsAction;
use HiEvents\Http\Actions\Events\Stats\GetEventCheckInStatsAction;
use HiEvents\Http\Actions\Events\UpdateEventAction;
use HiEvents\Http\Actions\Events\DeleteEventAction;
use HiEvents\Http\Actions\Events\GetEventDeletionStatusAction;
use HiEvents\Http\Actions\Events\UpdateEventStatusAction;
use HiEvents\Http\Actions\EventSettings\EditEventSettingsAction;
use HiEvents\Http\Actions\EventSettings\GetEventSettingsAction;
use HiEvents\Http\Actions\EventSettings\GetPlatformFeePreviewAction;
use HiEvents\Http\Actions\EmailTemplates\CreateOrganizerEmailTemplateAction;
use HiEvents\Http\Actions\EmailTemplates\CreateEventEmailTemplateAction;
use HiEvents\Http\Actions\EmailTemplates\UpdateOrganizerEmailTemplateAction;
use HiEvents\Http\Actions\EmailTemplates\UpdateEventEmailTemplateAction;
use HiEvents\Http\Actions\EmailTemplates\GetOrganizerEmailTemplatesAction;
use HiEvents\Http\Actions\EmailTemplates\GetEventEmailTemplatesAction;
use HiEvents\Http\Actions\EmailTemplates\DeleteOrganizerEmailTemplateAction;
use HiEvents\Http\Actions\EmailTemplates\DeleteEventEmailTemplateAction;
use HiEvents\Http\Actions\EmailTemplates\PreviewOrganizerEmailTemplateAction;
use HiEvents\Http\Actions\EmailTemplates\PreviewEventEmailTemplateAction;
use HiEvents\Http\Actions\EmailTemplates\GetAvailableTokensAction;
use HiEvents\Http\Actions\EmailTemplates\GetDefaultEmailTemplateAction;
use HiEvents\Http\Actions\EmailTemplates\GetOrganizerSampleEmailAction;
use HiEvents\Http\Actions\EmailTemplates\UpsertOrganizerEmailCustomizationAction;
use HiEvents\Http\Actions\EmailTemplates\SendOrganizerTestEmailAction;
use HiEvents\Http\Actions\EventSettings\PartialEditEventSettingsAction;
use HiEvents\Http\Actions\EventSettings\SetEventDayLicenceAction;
use HiEvents\Http\Actions\DayLicence\ExportDayLicencesAction;
use HiEvents\Http\Actions\DayLicence\GetDayLicenceSummaryAction;
use HiEvents\Http\Actions\Images\CreateImageAction;
use HiEvents\Http\Actions\Images\DeleteImageAction;
use HiEvents\Http\Actions\Messages\CancelMessageAction;
use HiEvents\Http\Actions\Messages\GetMessageRecipientsAction;
use HiEvents\Http\Actions\Messages\GetMessagesAction;
use HiEvents\Http\Actions\Messages\SendMessageAction;
use HiEvents\Http\Actions\Orders\CancelOrderAction;
use HiEvents\Http\Actions\ApiTokens\CreateApiTokenAction;
use HiEvents\Http\Actions\Mcp\McpAction;
use HiEvents\Http\Actions\ApiTokens\DeleteApiTokenAction;
use HiEvents\Http\Actions\ApiTokens\GetApiTokensAction;
use HiEvents\Http\Actions\Orders\DownloadDonationReceiptAction;
use HiEvents\Http\Actions\Orders\Deposits\GetEventDepositsAction;
use HiEvents\Http\Actions\Orders\Deposits\SplitDepositRetentionAction;
use HiEvents\Http\Actions\Orders\Deposits\UpdateOrderDepositAction;
use HiEvents\Http\Actions\Orders\DownloadOrderInvoiceAction;
use HiEvents\Http\Actions\Orders\EditOrderAction;
use HiEvents\Http\Actions\Orders\ExportOrdersAction;
use HiEvents\Http\Actions\Orders\GetOrderAction;
use HiEvents\Http\Actions\Orders\GetOrderDocumentsAction;
use HiEvents\Http\Actions\Orders\GetOrdersAction;
use HiEvents\Http\Actions\Orders\MarkOrderAsPaidAction;
use HiEvents\Http\Actions\Orders\MessageOrderAction;
use HiEvents\Http\Actions\Orders\Payment\RefundOrderAction;
use HiEvents\Http\Actions\Orders\Payment\Stripe\CreatePaymentIntentActionPublic;
use HiEvents\Http\Actions\Orders\Payment\Stripe\GetPaymentIntentActionPublic;
use HiEvents\Http\Actions\Orders\Public\AbandonOrderActionPublic;
use HiEvents\Http\Actions\Orders\Public\ApplyPromoCodeToOrderActionPublic;
use HiEvents\Http\Actions\Orders\Public\CompleteOrderActionPublic;
use HiEvents\Http\Actions\Orders\Public\CreateOrderActionPublic;
use HiEvents\Http\Actions\Orders\Public\DownloadDonationReceiptPublicAction;
use HiEvents\Http\Actions\Orders\Public\SetPlatformContributionAction;
use HiEvents\Http\Actions\Orders\Public\SetOrderProductQuantityActionPublic;
use HiEvents\Http\Actions\Orders\Public\DownloadOrderInvoicePublicAction;
use HiEvents\Http\Actions\Orders\Public\GetOrderActionPublic;
use HiEvents\Http\Actions\Orders\Public\TransitionOrderToOfflinePaymentPublicAction;
use HiEvents\Http\Actions\Orders\ResendOrderConfirmationAction;
use HiEvents\Http\Actions\Organizers\CreateOrganizerAction;
use HiEvents\Http\Actions\SelfService\EditAttendeePublicAction;
use HiEvents\Http\Actions\Attendees\Public\GetParticipantSignaturesPublicAction;
use HiEvents\Http\Actions\Attendees\Public\SignParticipantSignaturesPublicAction;
use HiEvents\Http\Actions\Attendees\Public\GetTicketTransferPublicAction;
use HiEvents\Http\Actions\Attendees\Public\TransferTicketPublicAction;
use HiEvents\Http\Actions\Attendees\Public\GetTransferredHolderDetailsPublicAction;
use HiEvents\Http\Actions\Attendees\Public\SaveTransferredHolderDetailsPublicAction;
use HiEvents\Http\Actions\CheckInLists\Public\GetCheckInAttendeeSignaturesPublicAction;
use HiEvents\Http\Actions\CheckInLists\Public\SignCheckInAttendeeSignaturesPublicAction;
use HiEvents\Http\Actions\SelfService\EditOrderPublicAction;
use HiEvents\Http\Actions\SelfService\ResendAttendeeTicketPublicAction;
use HiEvents\Http\Actions\SelfService\ResendOrderConfirmationPublicAction;
use HiEvents\Http\Actions\Organizers\EditOrganizerAction;
use HiEvents\Http\Actions\Organizers\GetOrganizerAction;
use HiEvents\Http\Actions\Organizers\PageImport\ImportOrganizerPageAction;
use HiEvents\Http\Actions\Organizers\Stripe\ConnectOrganizerStripeAction;
use HiEvents\Http\Actions\Organizers\Stripe\DisconnectOrganizerStripeAction;
use HiEvents\Http\Actions\Organizers\Stripe\GetOrganizerStripeConnectionAction;
use HiEvents\Http\Actions\Organizers\GetOrganizerEventsAction;
use HiEvents\Http\Actions\Organizers\GetOrganizersAction;
use HiEvents\Http\Actions\Organizers\GetPublicOrganizerAction;
use HiEvents\Http\Actions\Organizers\Orders\ExportOrganizerOrdersAction;
use HiEvents\Http\Actions\Organizers\Orders\GetOrganizerOrdersAction;
use HiEvents\Http\Actions\Organizers\Public\SendOrganizerContactMessagePublicAction;
use HiEvents\Http\Actions\Organizers\Messages\DeleteOrganizerMessageAction;
use HiEvents\Http\Actions\Organizers\Messages\GetOrganizerMessagesAction;
use HiEvents\Http\Actions\Organizers\Documents\CreateOrganizerDocumentAction;
use HiEvents\Http\Actions\Organizers\Documents\ImportOrganizerDocumentPdfAction;
use HiEvents\Http\Actions\Organizers\Documents\DeleteOrganizerDocumentAction;
use HiEvents\Http\Actions\Organizers\Documents\DuplicateOrganizerDocumentAction;
use HiEvents\Http\Actions\Organizers\Documents\GetOrganizerDocumentAction;
use HiEvents\Http\Actions\Organizers\Documents\GetOrganizerDocumentPdfAction;
use HiEvents\Http\Actions\Organizers\Documents\GetOrganizerDocumentsAction;
use HiEvents\Http\Actions\Organizers\Documents\UpdateOrganizerDocumentAction;
use HiEvents\Http\Actions\Events\GetEventDocumentsPublicAction;
use HiEvents\Http\Actions\Events\RouteFiles\DeleteEventRouteFileAction;
use HiEvents\Http\Actions\Events\RouteFiles\DownloadEventRouteFilePublicAction;
use HiEvents\Http\Actions\Events\RouteFiles\GetEventRouteFilesAction;
use HiEvents\Http\Actions\Events\RouteFiles\GetEventRouteFilesPublicAction;
use HiEvents\Http\Actions\Events\RouteFiles\ReplaceEventRouteFileAction;
use HiEvents\Http\Actions\Events\RouteFiles\UpdateEventRouteFileAction;
use HiEvents\Http\Actions\Events\RouteFiles\UploadEventRouteFileAction;
use HiEvents\Http\Actions\LiveTracks\GetEventLiveTracksAction;
use HiEvents\Http\Actions\LiveTracks\GetLiveTrackPointsAction;
use HiEvents\Http\Actions\LiveTracks\Public\DeleteAttendeeLiveTrackPublicAction;
use HiEvents\Http\Actions\LiveTracks\Public\GetAttendeeLiveTrackPublicAction;
use HiEvents\Http\Actions\LiveTracks\Public\ShareAttendeeLiveTrackPublicAction;
use HiEvents\Http\Actions\Teams\DeleteTeamAction;
use HiEvents\Http\Actions\Teams\GetEventTeamsAction;
use HiEvents\Http\Actions\Teams\RemoveTeamMemberAction;
use HiEvents\Http\Actions\Teams\UpdateTeamAction;
use HiEvents\Http\Actions\Teams\Public\CreateAttendeeTeamPublicAction;
use HiEvents\Http\Actions\Teams\Public\GetAttendeeTeamPublicAction;
use HiEvents\Http\Actions\Teams\Public\GetTeamInvitePublicAction;
use HiEvents\Http\Actions\Teams\Public\JoinAttendeeTeamPublicAction;
use HiEvents\Http\Actions\Teams\Public\LeaveAttendeeTeamPublicAction;
use HiEvents\Http\Actions\Teams\Public\RemoveAttendeeTeamMemberPublicAction;
use HiEvents\Http\Actions\Teams\Public\RenameAttendeeTeamPublicAction;
use HiEvents\Http\Actions\Teams\Public\SetAttendeeTeamLegPublicAction;
use HiEvents\Http\Actions\Attendees\GetAttendeeDocumentsAction;
use HiEvents\Http\Actions\Attendees\GetAttendeeDocumentPdfAction;
use HiEvents\Http\Actions\Organizers\Messages\GetOrganizerUnreadMessagesCountAction;
use HiEvents\Http\Actions\Organizers\Messages\MarkAllOrganizerMessagesReadAction;
use HiEvents\Http\Actions\Organizers\Messages\ReplyToOrganizerMessageAction;
use HiEvents\Http\Actions\Organizers\Messages\UpdateOrganizerMessageAction;
use HiEvents\Http\Actions\Users\Push\CreatePushSubscriptionAction;
use HiEvents\Http\Actions\Users\Push\DeletePushSubscriptionAction;
use HiEvents\Http\Actions\Users\Push\GetWebPushPublicKeyAction;
use HiEvents\Http\Actions\Organizers\Settings\GetOrganizerSettingsAction;
use HiEvents\Http\Actions\Organizers\Settings\ApplyOrganizerDefaultsToEventsAction;
use HiEvents\Http\Actions\Organizers\Settings\PartialUpdateOrganizerSettingsAction;
use HiEvents\Http\Actions\Organizers\Achievements\GetOrganizerAchievementsAction;
use HiEvents\Http\Actions\Organizers\Achievements\MarkOrganizerAchievementsSeenAction;
use HiEvents\Http\Actions\Organizers\Stats\GetOrganizerStatsAction;
use HiEvents\Http\Actions\Organizers\DeleteOrganizerAction;
use HiEvents\Http\Actions\Organizers\GetOrganizerDeletionStatusAction;
use HiEvents\Http\Actions\Organizers\UpdateOrganizerStatusAction;
use HiEvents\Http\Actions\Organizers\Webhooks\CreateOrganizerWebhookAction;
use HiEvents\Http\Actions\Organizers\Webhooks\DeleteOrganizerWebhookAction;
use HiEvents\Http\Actions\Organizers\Webhooks\EditOrganizerWebhookAction;
use HiEvents\Http\Actions\Organizers\Webhooks\GetOrganizerWebhookAction;
use HiEvents\Http\Actions\Organizers\Webhooks\GetOrganizerWebhookLogsAction;
use HiEvents\Http\Actions\Organizers\Webhooks\GetOrganizerWebhooksAction;
use HiEvents\Http\Actions\ProductCategories\CreateProductCategoryAction;
use HiEvents\Http\Actions\ProductCategories\DeleteProductCategoryAction;
use HiEvents\Http\Actions\ProductCategories\EditProductCategoryAction;
use HiEvents\Http\Actions\ProductCategories\GetProductCategoriesAction;
use HiEvents\Http\Actions\ProductCategories\GetProductCategoryAction;
use HiEvents\Http\Actions\Products\CreateProductAction;
use HiEvents\Http\Actions\Products\DeleteProductAction;
use HiEvents\Http\Actions\Products\EditProductAction;
use HiEvents\Http\Actions\Products\GetProductAction;
use HiEvents\Http\Actions\Products\GetProductsAction;
use HiEvents\Http\Actions\Products\GetReusableProductsAction;
use HiEvents\Http\Actions\Products\HideReusableProductAction;
use HiEvents\Http\Actions\Products\ReuseProductsAction;
use HiEvents\Http\Actions\Products\SortProductsAction;
use HiEvents\Http\Actions\PromoCodes\CreatePromoCodeAction;
use HiEvents\Http\Actions\PromoCodes\DeletePromoCodeAction;
use HiEvents\Http\Actions\PromoCodes\GetPromoCodeAction;
use HiEvents\Http\Actions\PromoCodes\GetPromoCodePublic;
use HiEvents\Http\Actions\PromoCodes\GetPromoCodesAction;
use HiEvents\Http\Actions\PromoCodes\UpdatePromoCodeAction;
use HiEvents\Http\Actions\BibNumbers\AssignBibNumbersAction;
use HiEvents\Http\Actions\BibNumbers\UpdateBibNumberStartsAction;
use HiEvents\Http\Actions\Questions\AddParticipantFormAction;
use HiEvents\Http\Actions\Questions\CreateQuestionAction;
use HiEvents\Http\Actions\Questions\DeleteQuestionAction;
use HiEvents\Http\Actions\Questions\EditQuestionAction;
use HiEvents\Http\Actions\Questions\EditQuestionAnswerAction;
use HiEvents\Http\Actions\Questions\ExportQuestionAnswersAction;
use HiEvents\Http\Actions\Questions\GetQuestionAction;
use HiEvents\Http\Actions\Questions\GetQuestionsAction;
use HiEvents\Http\Actions\Questions\GetQuestionsPublicAction;
use HiEvents\Http\Actions\Questions\SortQuestionsAction;
use HiEvents\Http\Actions\Reports\ExportOrganizerReportAction;
use HiEvents\Http\Actions\Reports\GetOrganizerReportAction;
use HiEvents\Http\Actions\Reports\GetReportAction;
use HiEvents\Http\Actions\Sitemap\GetSitemapEventsAction;
use HiEvents\Http\Actions\Sitemap\GetSitemapIndexAction;
use HiEvents\Http\Actions\Sitemap\GetSitemapOrganizersAction;
use HiEvents\Http\Actions\TaxesAndFees\CreateTaxOrFeeAction;
use HiEvents\Http\Actions\TaxesAndFees\DeleteTaxOrFeeAction;
use HiEvents\Http\Actions\TaxesAndFees\EditTaxOrFeeAction;
use HiEvents\Http\Actions\TaxesAndFees\GetTaxOrFeeAction;
use HiEvents\Http\Actions\Users\CancelEmailChangeAction;
use HiEvents\Http\Actions\Users\ConfirmEmailAddressAction;
use HiEvents\Http\Actions\Users\ConfirmEmailChangeAction;
use HiEvents\Http\Actions\Users\ConfirmEmailWithCodeAction;
use HiEvents\Http\Actions\Users\CreateUserAction;
use HiEvents\Http\Actions\Users\DeleteInvitationAction;
use HiEvents\Http\Actions\Users\GetMeAction;
use HiEvents\Http\Actions\Users\GetMyAccountsAction;
use HiEvents\Http\Actions\Users\GetUserAction;
use HiEvents\Http\Actions\Users\GetUsersAction;
use HiEvents\Http\Actions\Users\ResendEmailConfirmationAction;
use HiEvents\Http\Actions\Users\ResendInvitationAction;
use HiEvents\Http\Actions\Users\UpdateMeAction;
use HiEvents\Http\Actions\Users\UpdateUserAction;
use HiEvents\Http\Actions\Users\UpdateUserNotificationEmailsAction;
use HiEvents\Http\Actions\Admin\Accounts\AssignConfigurationAction;
use HiEvents\Http\Actions\Admin\Assistant\GetAssistantUsageAction;
use HiEvents\Http\Actions\Admin\Assistant\UpdateAssistantBudgetAction;
use HiEvents\Http\Actions\Admin\Assistant\UpdateAssistantModelAction;
use HiEvents\Http\Actions\Admin\Accounts\GetAccountAction as GetAdminAccountAction;
use HiEvents\Http\Actions\Admin\Accounts\GetAllAccountsAction as GetAllAdminAccountsAction;
use HiEvents\Http\Actions\Admin\Accounts\UpdateAccountVatSettingAction as UpdateAdminAccountVatSettingAction;
use HiEvents\Http\Actions\Admin\Configurations\CreateConfigurationAction;
use HiEvents\Http\Actions\Admin\Configurations\DeleteConfigurationAction;
use HiEvents\Http\Actions\Admin\Configurations\GetAllConfigurationsAction;
use HiEvents\Http\Actions\Admin\Configurations\UpdateConfigurationAction;
use HiEvents\Http\Actions\Admin\Events\GetAllEventsAction as GetAllAdminEventsAction;
use HiEvents\Http\Actions\Admin\Events\GetUpcomingEventsAction;
use HiEvents\Http\Actions\Admin\FailedJobs\DeleteAllFailedJobsAction;
use HiEvents\Http\Actions\Admin\FailedJobs\DeleteFailedJobAction;
use HiEvents\Http\Actions\Admin\FailedJobs\GetAllFailedJobsAction;
use HiEvents\Http\Actions\Admin\FailedJobs\RetryAllFailedJobsAction;
use HiEvents\Http\Actions\Admin\FailedJobs\RetryFailedJobAction;
use HiEvents\Http\Actions\Admin\Messages\ApproveMessageAction;
use HiEvents\Http\Actions\Admin\Messages\GetAllMessagesAction as GetAllAdminMessagesAction;
use HiEvents\Http\Actions\Admin\GetMessagingTiersAction;
use HiEvents\Http\Actions\Admin\Accounts\UpdateAccountMessagingTierAction;
use HiEvents\Http\Actions\Admin\Accounts\UpdateAccountTrustSettingsAction;
use HiEvents\Http\Actions\Admin\Orders\GetAllOrdersAction;
use HiEvents\Http\Actions\Admin\Attribution\GetUtmAttributionStatsAction;
use HiEvents\Http\Actions\Admin\GetSystemInfoAction;
use HiEvents\Http\Actions\Admin\Stats\GetAdminDashboardDataAction;
use HiEvents\Http\Actions\Admin\Stats\GetPlatformRevenueAction;
use HiEvents\Http\Actions\Admin\Stats\GetAdminStatsAction;
use HiEvents\Http\Actions\Admin\RegistrationInvites\CreateRegistrationInviteAction;
use HiEvents\Http\Actions\Admin\RegistrationInvites\GetAllRegistrationInvitesAction;
use HiEvents\Http\Actions\Admin\RegistrationInvites\RevokeRegistrationInviteAction;
use HiEvents\Http\Actions\Admin\Users\GetAllUsersAction;
use HiEvents\Http\Actions\Admin\Users\StartImpersonationAction;
use HiEvents\Http\Actions\Admin\Users\StopImpersonationAction;
use HiEvents\Http\Actions\TicketLookup\CloseTicketLookupSessionAction;
use HiEvents\Http\Actions\TicketLookup\GetTicketLookupOrdersAction;
use HiEvents\Http\Actions\TicketLookup\OpenTicketLookupSessionAction;
use HiEvents\Http\Actions\TicketLookup\SendTicketLookupEmailAction;
use HiEvents\Http\Actions\Waitlist\Organizer\CancelWaitlistEntryAction;
use HiEvents\Http\Actions\Waitlist\Organizer\GetWaitlistEntriesAction;
use HiEvents\Http\Actions\Waitlist\Organizer\GetWaitlistStatsAction;
use HiEvents\Http\Actions\Waitlist\Organizer\OfferWaitlistEntryAction;
use HiEvents\Http\Actions\Waitlist\Public\CancelWaitlistEntryActionPublic;
use HiEvents\Http\Actions\Waitlist\Public\CreateWaitlistEntryActionPublic;
use HiEvents\Http\Actions\Wallet\AppleWebService\GetLatestAppleWalletPassAction;
use HiEvents\Http\Actions\Wallet\AppleWebService\GetUpdatedAppleWalletPassesAction;
use HiEvents\Http\Actions\Wallet\AppleWebService\LogAppleWalletErrorsAction;
use HiEvents\Http\Actions\Wallet\AppleWebService\RegisterAppleWalletDeviceAction;
use HiEvents\Http\Actions\Wallet\AppleWebService\UnregisterAppleWalletDeviceAction;
use HiEvents\Http\Actions\Wallet\GetAppleWalletPassPublicAction;
use HiEvents\Http\Actions\Wallet\GetAttendeeAppleWalletPassPublicAction;
use HiEvents\Http\Actions\Wallet\GetGoogleWalletPassPublicAction;
use HiEvents\Http\Actions\Webhooks\CreateWebhookAction;
use HiEvents\Http\Actions\Webhooks\DeleteWebhookAction;
use HiEvents\Http\Actions\Webhooks\EditWebhookAction;
use HiEvents\Http\Actions\Webhooks\GetWebhookAction;
use HiEvents\Http\Actions\Webhooks\GetWebhookLogsAction;
use HiEvents\Http\Actions\Webhooks\GetWebhooksAction;
use Illuminate\Routing\Router;

/** @var Router|Router $router */
$router = app()->get('router');

$router->prefix('/auth')->group(
    function (Router $router): void {
        // Auth
        $router->post('/login', LoginAction::class)->name('auth.login')->middleware('throttle:login');
        $router->post('/logout', LogoutAction::class)->name('auth.logout');
        $router->post('/register', CreateAccountAction::class)->name('auth.register')->middleware('throttle:register');
        $router->post('/forgot-password', ForgotPasswordAction::class)->name('auth.forgot-password')->middleware('throttle:account-email');

        // Invitations
        $router->get('/invitation/{invite_token}', GetUserInvitationAction::class)->name('auth.invitation');
        $router->post('/invitation/{invite_token}', AcceptInvitationAction::class)->name('auth.accept-invitation');

        // Invitations a creer un compte, quand l'inscription publique est fermee
        $router->get('/registration-invite/{registration_token}', GetRegistrationInviteAction::class)
            ->name('auth.registration-invite');

        // Reset Passwords
        $router->get('/reset-password/{reset_token}', ValidateResetPasswordTokenAction::class)->name('auth.validate-reset-password-token');
        $router->post('/reset-password/{reset_token}', ResetPasswordAction::class)->name('auth.reset-password')->middleware('throttle:account-code');
    }
);

/**
 * Logged In Routes
 */
$router->middleware(['auth:api'])->group(
    function (Router $router): void {
        // Auth
        $router->get('/auth/logout', LogoutAction::class);
        $router->post('/auth/switch-account', SwitchAccountAction::class);
        $router->post('/auth/refresh', RefreshTokenAction::class);

        // Users
        // Jetons d'application: permettent a une app tierce d'appeler cette meme
        // API sans stocker le mot de passe du compte. Cf. ExchangeApiTokenForJwt.
        $router->get('/api-tokens', GetApiTokensAction::class);
        $router->post('/api-tokens', CreateApiTokenAction::class);
        $router->delete('/api-tokens/{token_id}', DeleteApiTokenAction::class);

        $router->get('/users/me', GetMeAction::class);
        $router->get('/users/me/accounts', GetMyAccountsAction::class);
        $router->put('/users/me', UpdateMeAction::class);
        $router->post('/users', CreateUserAction::class);
        $router->get('/users', GetUsersAction::class);
        $router->get('/users/{user_id}', GetUserAction::class);
        $router->put('/users/{user_id}', UpdateUserAction::class);
        $router->put('/users/{user_id}/notification-emails', UpdateUserNotificationEmailsAction::class);
        $router->post('/users/{user_id}/email-change/{changeToken}', ConfirmEmailChangeAction::class);
        $router->post('/users/{user_id}/invitation', ResendInvitationAction::class);
        $router->delete('/users/{user_id}/invitation', DeleteInvitationAction::class);
        $router->delete('/users/{user_id}/email-change', CancelEmailChangeAction::class);
        $router->post('/users/{user_id}/confirm-email/{resetToken}', ConfirmEmailAddressAction::class);
        $router->post('/users/{user_id}/resend-email-confirmation', ResendEmailConfirmationAction::class)->middleware('throttle:account-email');
        $router->post('/users/{user_id}/confirm-email-with-code', ConfirmEmailWithCodeAction::class)->middleware('throttle:account-code');

        // Accounts
        $router->get('/accounts/{account_id?}', GetAccountAction::class);
        $router->put('/accounts/{account_id?}', UpdateAccountAction::class);
        $router->put('/accounts/{account_id}/event-types', UpdateAccountEventTypesAction::class);
        $router->get('/accounts/{account_id}/stripe/connect_accounts', GetStripeConnectAccountsAction::class);
        $router->post('/accounts/{account_id}/stripe/connect', CreateStripeConnectAccountAction::class);

        // VAT Settings
        $router->get('/accounts/{account_id}/vat-settings', GetAccountVatSettingAction::class);
        $router->post('/accounts/{account_id}/vat-settings', UpsertAccountVatSettingAction::class);

        // Organizers
        $router->post('/organizers', CreateOrganizerAction::class);
        // This is POST instead of PUT because you can't upload files via PUT in PHP (at least not easily)
        $router->post('/organizers/{organizer_id}', EditOrganizerAction::class);
        $router->put('/organizers/{organizer_id}/status', UpdateOrganizerStatusAction::class);
        $router->delete('/organizers/{organizer_id}', DeleteOrganizerAction::class);
        $router->get('/organizers/{organizer_id}/deletion-status', GetOrganizerDeletionStatusAction::class);
        $router->get('/organizers', GetOrganizersAction::class);
        $router->get('/organizers/{organizer_id}', GetOrganizerAction::class);
        $router->get('/organizers/{organizer_id}/events', GetOrganizerEventsAction::class);
        // « Remplir depuis votre site ou votre Instagram » de « Ma page ».
        $router->post('/organizers/{organizer_id}/page-import', ImportOrganizerPageAction::class)
            ->middleware('throttle:10,1');

        // Stripe propre a l'organisateur: il encaisse chez lui, le compte de la
        // billetterie ne servant que de repli
        $router->get('/organizers/{organizer_id}/stripe', GetOrganizerStripeConnectionAction::class);
        $router->post('/organizers/{organizer_id}/stripe/connect', ConnectOrganizerStripeAction::class);
        $router->delete('/organizers/{organizer_id}/stripe', DisconnectOrganizerStripeAction::class);
        $router->get('/organizers/{organizer_id}/stats', GetOrganizerStatsAction::class);
        $router->get('/organizers/{organizer_id}/achievements', GetOrganizerAchievementsAction::class);
        $router->post('/organizers/{organizer_id}/achievements/seen', MarkOrganizerAchievementsSeenAction::class);

        // La boite de reception (« Contacter » des pages publiques) et ses notifications
        $router->get('/organizers/{organizer_id}/messages', GetOrganizerMessagesAction::class);
        $router->get('/organizers/{organizer_id}/messages/unread-count', GetOrganizerUnreadMessagesCountAction::class);
        $router->post('/organizers/{organizer_id}/messages/read-all', MarkAllOrganizerMessagesReadAction::class);
        $router->patch('/organizers/{organizer_id}/messages/{message_id}', UpdateOrganizerMessageAction::class);
        $router->post('/organizers/{organizer_id}/messages/{message_id}/reply', ReplyToOrganizerMessageAction::class)->middleware('throttle:organizer-reply');
        $router->delete('/organizers/{organizer_id}/messages/{message_id}', DeleteOrganizerMessageAction::class);

        // Documents (attestations, decharges, formulaires) de l'organisateur
        $router->get('/organizers/{organizer_id}/documents', GetOrganizerDocumentsAction::class);
        $router->post('/organizers/{organizer_id}/documents', CreateOrganizerDocumentAction::class);
        $router->post('/organizers/{organizer_id}/documents/import', ImportOrganizerDocumentPdfAction::class);
        $router->get('/organizers/{organizer_id}/documents/{document_id}', GetOrganizerDocumentAction::class);
        $router->patch('/organizers/{organizer_id}/documents/{document_id}', UpdateOrganizerDocumentAction::class);
        $router->delete('/organizers/{organizer_id}/documents/{document_id}', DeleteOrganizerDocumentAction::class);
        $router->post('/organizers/{organizer_id}/documents/{document_id}/duplicate', DuplicateOrganizerDocumentAction::class);
        $router->get('/organizers/{organizer_id}/documents/{document_id}/pdf', GetOrganizerDocumentPdfAction::class);
        $router->get('/push/public-key', GetWebPushPublicKeyAction::class);
        $router->post('/push/subscriptions', CreatePushSubscriptionAction::class);
        $router->delete('/push/subscriptions', DeletePushSubscriptionAction::class);
        $router->get('/organizers/{organizer_id}/orders', GetOrganizerOrdersAction::class);
        $router->get('/organizers/{organizer_id}/orders/export', ExportOrganizerOrdersAction::class);
        $router->get('/organizers/{organizer_id}/settings', GetOrganizerSettingsAction::class);
        $router->patch('/organizers/{organizer_id}/settings', PartialUpdateOrganizerSettingsAction::class);
        $router->post('/organizers/{organizer_id}/settings/apply-to-events', ApplyOrganizerDefaultsToEventsAction::class);
        $router->get('/organizers/{organizer_id}/reports/{report_type}', GetOrganizerReportAction::class);
        $router->get('/organizers/{organizer_id}/reports/{report_type}/export', ExportOrganizerReportAction::class);
        $router->post('/organizers/{organizer_id}/webhooks', CreateOrganizerWebhookAction::class);
        $router->get('/organizers/{organizer_id}/webhooks', GetOrganizerWebhooksAction::class);
        $router->put('/organizers/{organizer_id}/webhooks/{webhook_id}', EditOrganizerWebhookAction::class);
        $router->get('/organizers/{organizer_id}/webhooks/{webhook_id}', GetOrganizerWebhookAction::class);
        $router->delete('/organizers/{organizer_id}/webhooks/{webhook_id}', DeleteOrganizerWebhookAction::class);
        $router->get('/organizers/{organizer_id}/webhooks/{webhook_id}/logs', GetOrganizerWebhookLogsAction::class);

        // Email Templates - Organizer level
        $router->get('/organizers/{organizerId}/email-templates', GetOrganizerEmailTemplatesAction::class);
        $router->get('/email-templates/defaults', GetDefaultEmailTemplateAction::class);
        $router->post('/organizers/{organizerId}/email-templates', CreateOrganizerEmailTemplateAction::class);
        $router->put('/organizers/{organizerId}/email-templates/{templateId}', UpdateOrganizerEmailTemplateAction::class);
        $router->delete('/organizers/{organizerId}/email-templates/{templateId}', DeleteOrganizerEmailTemplateAction::class);
        $router->post('/organizers/{organizerId}/email-templates/preview', PreviewOrganizerEmailTemplateAction::class);
        $router->get('/organizers/{organizerId}/email-templates/{templateType}/sample', GetOrganizerSampleEmailAction::class);
        $router->post('/organizers/{organizerId}/email-templates/{templateType}/test', SendOrganizerTestEmailAction::class)->middleware('throttle:10,10');
        $router->get('/email-templates/tokens/{templateType}', GetAvailableTokensAction::class);
        $router->put('/organizers/{organizerId}/email-customizations/{templateType}', UpsertOrganizerEmailCustomizationAction::class);

        // Taxes and Fees
        $router->post('/accounts/{account_id}/taxes-and-fees', CreateTaxOrFeeAction::class);
        $router->get('/accounts/{account_id}/taxes-and-fees', GetTaxOrFeeAction::class);
        $router->put('/accounts/{account_id}/taxes-and-fees/{tax_or_fee_id}', EditTaxOrFeeAction::class);
        $router->delete('/accounts/{account_id}/taxes-and-fees/{tax_or_fee_id}', DeleteTaxOrFeeAction::class);

        // Events
        $router->post('/events', CreateEventAction::class);
        $router->get('/events', GetEventsAction::class);
        $router->get('/events/{event_id}', GetEventAction::class);
        $router->put('/events/{event_id}', UpdateEventAction::class);
        $router->put('/events/{event_id}/status', UpdateEventStatusAction::class);
        $router->delete('/events/{event_id}', DeleteEventAction::class);
        $router->get('/events/{event_id}/deletion-status', GetEventDeletionStatusAction::class);
        $router->post('/events/{event_id}/duplicate', DuplicateEventAction::class);
        $router->post('/events/{event_id}/repeat', RepeatEventAction::class);

        // Product Categories
        $router->post('/events/{event_id}/product-categories', CreateProductCategoryAction::class);
        $router->get('/events/{event_id}/product-categories', GetProductCategoriesAction::class);
        $router->get('/events/{event_id}/product-categories/{category_id}', GetProductCategoryAction::class);
        $router->put('/events/{event_id}/product-categories/{category_id}', EditProductCategoryAction::class);
        $router->delete('/events/{event_id}/product-categories/{category_id}', DeleteProductCategoryAction::class);

        // Products
        $router->post('/events/{event_id}/products', CreateProductAction::class);
        $router->post('/events/{event_id}/products/sort', SortProductsAction::class);
        $router->put('/events/{event_id}/products/{ticket_id}', EditProductAction::class);
        $router->get('/events/{event_id}/products/{ticket_id}', GetProductAction::class);
        $router->delete('/events/{event_id}/products/{ticket_id}', DeleteProductAction::class);
        $router->get('/events/{event_id}/products', GetProductsAction::class);
        $router->get('/events/{event_id}/reusable-products', GetReusableProductsAction::class);
        $router->post('/events/{event_id}/reusable-products', ReuseProductsAction::class);
        $router->delete('/events/{event_id}/reusable-products/{product_id}', HideReusableProductAction::class);

        // « Mauvaise météo ? »: postpone or cancel the event, participants told and refunded
        $router->get('/events/{event_id}/weather', GetEventChangeStatusAction::class);
        $router->post('/events/{event_id}/postpone', PostponeEventAction::class);
        $router->post('/events/{event_id}/cancel', CancelEventAction::class);

        // Stats
        $router->get('/events/{event_id}/stats', GetEventStatsAction::class);
        $router->get('/events/{event_id}/check_in_stats', GetEventCheckInStatsAction::class);

        // Email Templates - Event level
        $router->get('/events/{eventId}/email-templates', GetEventEmailTemplatesAction::class);
        $router->post('/events/{eventId}/email-templates', CreateEventEmailTemplateAction::class);
        $router->put('/events/{eventId}/email-templates/{templateId}', UpdateEventEmailTemplateAction::class);
        $router->delete('/events/{eventId}/email-templates/{templateId}', DeleteEventEmailTemplateAction::class);
        $router->post('/events/{eventId}/email-templates/preview', PreviewEventEmailTemplateAction::class);

        // Attendees
        $router->post('/events/{event_id}/attendees', CreateAttendeeAction::class);
        $router->get('/events/{event_id}/attendees', GetAttendeesAction::class);
        $router->get('/events/{event_id}/attendees/{attendee_id}', GetAttendeeAction::class);
        $router->put('/events/{event_id}/attendees/{attendee_id}', EditAttendeeAction::class);
        $router->patch('/events/{event_id}/attendees/{attendee_id}', PartialEditAttendeeAction::class);
        $router->get('/events/{event_id}/attendees/{attendee_id}/documents', GetAttendeeDocumentsAction::class);
        $router->get('/events/{event_id}/attendees/{attendee_id}/documents/{document_id}/pdf', GetAttendeeDocumentPdfAction::class);
        $router->post('/events/{event_id}/attendees/export', ExportAttendeesAction::class);
        $router->post('/events/{event_id}/attendees/{attendee_public_id}/resend-ticket', ResendAttendeeTicketAction::class);
        $router->post('/events/{event_id}/attendees/{attendee_public_id}/check_in', CheckInAttendeeAction::class);

        // Orders
        $router->get('/events/{event_id}/orders', GetOrdersAction::class);
        $router->get('/events/{event_id}/orders/{order_id}', GetOrderAction::class);
        $router->get('/events/{event_id}/orders/{order_id}/documents', GetOrderDocumentsAction::class);
        $router->put('/events/{event_id}/orders/{order_id}', EditOrderAction::class);
        $router->post('/events/{event_id}/orders/{order_id}/message', MessageOrderAction::class);
        $router->post('/events/{event_id}/orders/{order_id}/refund', RefundOrderAction::class);
        $router->post('/events/{event_id}/orders/{order_id}/resend_confirmation', ResendOrderConfirmationAction::class);
        $router->post('/events/{event_id}/orders/{order_id}/cancel', CancelOrderAction::class);
        $router->post('/events/{event_id}/orders/{order_id}/mark-as-paid', MarkOrderAsPaidAction::class);
        $router->post('/events/{event_id}/orders/export', ExportOrdersAction::class);
        $router->get('/events/{event_id}/orders/{order_id}/invoice', DownloadOrderInvoiceAction::class);
        $router->get('/events/{event_id}/orders/{order_id}/donation-receipt', DownloadDonationReceiptAction::class);
        $router->get('/events/{event_id}/deposits', GetEventDepositsAction::class);
        $router->post('/events/{event_id}/deposits/split', SplitDepositRetentionAction::class);
        $router->put('/events/{event_id}/orders/{order_id}/deposit', UpdateOrderDepositAction::class);

        // Questions
        $router->post('/events/{event_id}/questions', CreateQuestionAction::class);
        $router->post('/events/{event_id}/questions/participant-form', AddParticipantFormAction::class);
        $router->put('/events/{event_id}/questions/{question_id}', EditQuestionAction::class);
        $router->get('/events/{event_id}/questions/{question_id}', GetQuestionAction::class);
        $router->delete('/events/{event_id}/questions/{question_id}', DeleteQuestionAction::class);
        $router->get('/events/{event_id}/questions', GetQuestionsAction::class);
        $router->post('/events/{event_id}/questions/export', ExportOrdersAction::class);
        $router->post('/events/{event_id}/questions/sort', SortQuestionsAction::class);
        $router->put('/events/{event_id}/questions/{question_id}/answers/{answer_id}', EditQuestionAnswerAction::class);
        $router->match(['get', 'post'], '/events/{event_id}/questions/answers/export', ExportQuestionAnswersAction::class);

        // Bib numbers
        $router->put('/events/{event_id}/bib-numbers', UpdateBibNumberStartsAction::class);
        $router->post('/events/{event_id}/bib-numbers/assign', AssignBibNumbersAction::class);

        // Images
        $router->post('/events/{event_id}/images', CreateEventImageAction::class);
        $router->get('/events/{event_id}/images', GetEventImagesAction::class);
        $router->delete('/events/{event_id}/images/{image_id}', DeleteEventImageAction::class);
        $router->put('/events/{event_id}/images/order', ReorderEventGalleryAction::class);

        // GPX courses, downloaded by participants from their ticket
        $router->get('/events/{event_id}/route-files', GetEventRouteFilesAction::class);
        $router->post('/events/{event_id}/route-files', UploadEventRouteFileAction::class);
        $router->patch('/events/{event_id}/route-files/{route_file_id}', UpdateEventRouteFileAction::class);
        $router->post('/events/{event_id}/route-files/{route_file_id}/file', ReplaceEventRouteFileAction::class);
        $router->delete('/events/{event_id}/route-files/{route_file_id}', DeleteEventRouteFileAction::class);

        // « Suivi en direct »: the participants who share their Garmin LiveTrack, on the course
        $router->get('/events/{event_id}/live-tracks', GetEventLiveTracksAction::class);
        $router->get('/events/{event_id}/live-tracks/{live_track_id}/points', GetLiveTrackPointsAction::class);

        // « Équipes »: the teams of a ticket offered in teams, with their members
        $router->get('/events/{event_id}/teams', GetEventTeamsAction::class);
        $router->put('/events/{event_id}/teams/{team_id}', UpdateTeamAction::class);
        $router->delete('/events/{event_id}/teams/{team_id}', DeleteTeamAction::class);
        $router->delete('/events/{event_id}/teams/{team_id}/members/{attendee_id}', RemoveTeamMemberAction::class);

        // Promo Codes
        $router->post('/events/{event_id}/promo-codes', CreatePromoCodeAction::class);
        $router->put('/events/{event_id}/promo-codes/{promo_code_id}', UpdatePromoCodeAction::class);
        $router->get('/events/{event_id}/promo-codes', GetPromoCodesAction::class);
        $router->get('/events/{event_id}/promo-codes/{promo_code_id}', GetPromoCodeAction::class);
        $router->delete('/events/{event_id}/promo-codes/{promo_code_id}', DeletePromoCodeAction::class);

        // Affiliates
        $router->post('/events/{event_id}/affiliates', CreateAffiliateAction::class);
        $router->put('/events/{event_id}/affiliates/{affiliate_id}', UpdateAffiliateAction::class);
        $router->get('/events/{event_id}/affiliates', GetAffiliatesAction::class);
        $router->get('/events/{event_id}/affiliates/{affiliate_id}', GetAffiliateAction::class);
        $router->delete('/events/{event_id}/affiliates/{affiliate_id}', DeleteAffiliateAction::class);
        $router->post('/events/{event_id}/affiliates/export', ExportAffiliatesAction::class);

        // Messages
        $router->post('/events/{event_id}/messages', SendMessageAction::class);
        $router->get('/events/{event_id}/messages', GetMessagesAction::class);
        $router->post('/events/{event_id}/messages/{message_id}/cancel', CancelMessageAction::class);
        $router->get('/events/{event_id}/messages/{message_id}/recipients', GetMessageRecipientsAction::class);

        // Event Settings
        $router->get('/events/{event_id}/settings', GetEventSettingsAction::class);
        $router->put('/events/{event_id}/settings', EditEventSettingsAction::class);
        $router->patch('/events/{event_id}/settings', PartialEditEventSettingsAction::class);
        $router->get('/events/{event_id}/settings/platform-fee-preview', GetPlatformFeePreviewAction::class);
        $router->put('/events/{event_id}/settings/day-licence', SetEventDayLicenceAction::class);
        $router->get('/events/{event_id}/day-licences/summary', GetDayLicenceSummaryAction::class);
        $router->post('/events/{event_id}/day-licences/export', ExportDayLicencesAction::class);

        // Capacity Assignments
        $router->post('/events/{event_id}/capacity-assignments', CreateCapacityAssignmentAction::class);
        $router->get('/events/{event_id}/capacity-assignments', GetCapacityAssignmentsAction::class);
        $router->get('/events/{event_id}/capacity-assignments/{capacity_assignment_id}', GetCapacityAssignmentAction::class);
        $router->put('/events/{event_id}/capacity-assignments/{capacity_assignment_id}', UpdateCapacityAssignmentAction::class);
        $router->delete('/events/{event_id}/capacity-assignments/{capacity_assignment_id}', DeleteCapacityAssignmentAction::class);

        // Check-In Lists
        $router->post('/events/{event_id}/check-in-lists', CreateCheckInListAction::class);
        $router->get('/events/{event_id}/check-in-lists', GetCheckInListsAction::class);
        $router->get('/events/{event_id}/check-in-lists/{check_in_list_id}', GetCheckInListAction::class);
        $router->put('/events/{event_id}/check-in-lists/{check_in_list_id}', UpdateCheckInListAction::class);
        $router->delete('/events/{event_id}/check-in-lists/{check_in_list_id}', DeleteCheckInListAction::class);

        // Webhooks
        $router->post('/events/{event_id}/webhooks', CreateWebhookAction::class);
        $router->get('/events/{event_id}/webhooks', GetWebhooksAction::class);
        $router->put('/events/{event_id}/webhooks/{webhook_id}', EditWebhookAction::class);
        $router->get('/events/{event_id}/webhooks/{webhook_id}', GetWebhookAction::class);
        $router->delete('/events/{event_id}/webhooks/{webhook_id}', DeleteWebhookAction::class);
        $router->get('/events/{event_id}/webhooks/{webhook_id}/logs', GetWebhookLogsAction::class);

        // Reports
        $router->get('/events/{event_id}/reports/{report_type}', GetReportAction::class);

        // Waitlist
        $router->get('/events/{event_id}/waitlist', GetWaitlistEntriesAction::class);
        $router->get('/events/{event_id}/waitlist/stats', GetWaitlistStatsAction::class);
        $router->post('/events/{event_id}/waitlist/offer-next', OfferWaitlistEntryAction::class);
        $router->delete('/events/{event_id}/waitlist/{entry_id}', CancelWaitlistEntryAction::class);

        // Images
        $router->post('/images', CreateImageAction::class);
        $router->delete('/images/{image_id}', DeleteImageAction::class);

        // L'assistant des organisateurs (Claude) : voir AssistantTurnAction.
        $router->get('/assistant', GetAssistantAction::class);
        $router->post('/assistant', AssistantTurnAction::class)->middleware('throttle:30,1');
    }
);

// Le serveur MCP, pour les agents branches avec un jeton d'API. Hors du groupe auth:api : la
// poignee de main et la liste des outils repondent sans jeton, pour qu'un client verifie l'adresse
// avant qu'on y colle une cle ; les appels d'outils l'exigent (voir McpAction).
$router->match(['GET', 'POST', 'DELETE'], '/mcp', McpAction::class)->middleware('throttle:120,1');

$router->prefix('/admin')->middleware(['auth:api'])->group(
    function (Router $router): void {
        $router->get('/stats', GetAdminStatsAction::class);
        $router->get('/dashboard', GetAdminDashboardDataAction::class);
        $router->get('/platform-revenue', GetPlatformRevenueAction::class);
        $router->get('/assistant-usage', GetAssistantUsageAction::class);
        $router->put('/assistant-model', UpdateAssistantModelAction::class);
        $router->put('/assistant-budget', UpdateAssistantBudgetAction::class);
        $router->get('/attribution/stats', GetUtmAttributionStatsAction::class);
        $router->get('/accounts', GetAllAdminAccountsAction::class);
        $router->get('/accounts/{account_id}', GetAdminAccountAction::class);
        $router->put('/accounts/{account_id}/vat-settings', UpdateAdminAccountVatSettingAction::class);
        $router->put('/accounts/{account_id}/configuration', AssignConfigurationAction::class);
        $router->get('/configurations', GetAllConfigurationsAction::class);
        $router->post('/configurations', CreateConfigurationAction::class);
        $router->put('/configurations/{configuration_id}', UpdateConfigurationAction::class);
        $router->delete('/configurations/{configuration_id}', DeleteConfigurationAction::class);
        $router->get('/users', GetAllUsersAction::class);
        $router->get('/registration-invites', GetAllRegistrationInvitesAction::class);
        $router->post('/registration-invites', CreateRegistrationInviteAction::class);
        $router->delete('/registration-invites/{invite_id}', RevokeRegistrationInviteAction::class);
        $router->get('/events', GetAllAdminEventsAction::class);
        $router->get('/events/upcoming', GetUpcomingEventsAction::class);
        $router->get('/orders', GetAllOrdersAction::class);
        $router->post('/impersonate/{user_id}', StartImpersonationAction::class);
        $router->post('/stop-impersonation', StopImpersonationAction::class);

        // Failed Jobs
        $router->get('/failed-jobs', GetAllFailedJobsAction::class);
        $router->delete('/failed-jobs/{jobId}', DeleteFailedJobAction::class);
        $router->delete('/failed-jobs', DeleteAllFailedJobsAction::class);
        $router->post('/failed-jobs/{jobId}/retry', RetryFailedJobAction::class);
        $router->post('/failed-jobs/retry-all', RetryAllFailedJobsAction::class);

        // Messages
        $router->get('/messages', GetAllAdminMessagesAction::class);
        $router->post('/messages/{message_id}/approve', ApproveMessageAction::class);

        // Messaging Tiers
        $router->get('/messaging-tiers', GetMessagingTiersAction::class);
        $router->put('/accounts/{account_id}/messaging-tier', UpdateAccountMessagingTierAction::class);
        $router->put('/accounts/{account_id}/trust-settings', UpdateAccountTrustSettingsAction::class);

        // System Info
        $router->get('/system-info', GetSystemInfoAction::class);
    }
);

/**
 * Public routes
 */
$router->prefix('/public')->group(
    function (Router $router): void {
        // Events
        $router->get('/events/{event_id}', GetEventPublicAction::class);
        $router->get('/events/{event_id}/map-location', GetEventMapLocationPublicAction::class)
            ->middleware('throttle:30,1');
        $router->get('/events/{event_id}/documents', GetEventDocumentsPublicAction::class);
        $router->get('/events/{event_id}/route-files', GetEventRouteFilesPublicAction::class);
        $router->get('/events/{event_id}/route-files/{route_file_id}', DownloadEventRouteFilePublicAction::class)
            ->middleware('throttle:60,1');

        // Organizers
        $router->get('/organizers/{organizer_id}', GetPublicOrganizerAction::class);
        $router->get('/organizers/{organizer_id}/events', GetOrganizerEventsPublicAction::class);
        $router->get('/upcoming-events', GetUpcomingEventsPublicAction::class);
        $router->post('/organizers/{organizer_id}/contact', SendOrganizerContactMessagePublicAction::class)
            ->middleware('throttle:5,1');

        // Products
        $router->get('/events/{event_id}/products', GetEventPublicAction::class);

        // Orders
        $router->post('/events/{event_id}/order', CreateOrderActionPublic::class);
        $router->put('/events/{event_id}/order/{order_short_id}', CompleteOrderActionPublic::class);
        $router->get('/events/{event_id}/order/{order_short_id}', GetOrderActionPublic::class);
        $router->post('/events/{event_id}/order/{order_short_id}/abandon', AbandonOrderActionPublic::class);
        $router->post('/events/{event_id}/order/{order_short_id}/promo-code', ApplyPromoCodeToOrderActionPublic::class)
            ->middleware('throttle:10,1');
        // La merch ajoutee a la caisse, avant le paiement.
        $router->put('/events/{event_id}/order/{order_short_id}/products', SetOrderProductQuantityActionPublic::class)
            ->middleware('throttle:30,1');
        $router->post('/events/{event_id}/order/{order_short_id}/await-offline-payment', TransitionOrderToOfflinePaymentPublicAction::class);
        $router->get('/events/{event_id}/order/{order_short_id}/invoice', DownloadOrderInvoicePublicAction::class);
        $router->get('/events/{event_id}/order/{order_short_id}/donation-receipt', DownloadDonationReceiptPublicAction::class);

        // Attendees
        $router->get('/events/{event_id}/attendees/{attendee_short_id}', GetAttendeeActionPublic::class);
        // Ce qu'un participant signe lui-meme apres l'achat, depuis le lien de son billet.
        $router->get('/events/{event_id}/attendees/{attendee_short_id}/signatures', GetParticipantSignaturesPublicAction::class)
            ->middleware('throttle:self-service-edit');
        $router->post('/events/{event_id}/attendees/{attendee_short_id}/signatures', SignParticipantSignaturesPublicAction::class)
            ->middleware('throttle:self-service-edit');
        // A participant gives their ticket to someone else, within the organizer's rules.
        $router->get('/events/{event_id}/attendees/{attendee_short_id}/transfer', GetTicketTransferPublicAction::class)
            ->middleware('throttle:self-service-edit');
        $router->post('/events/{event_id}/attendees/{attendee_short_id}/transfer', TransferTicketPublicAction::class)
            ->middleware('throttle:self-service-edit');
        $router->get('/events/{event_id}/attendees/{attendee_short_id}/details', GetTransferredHolderDetailsPublicAction::class)
            ->middleware('throttle:self-service-edit');
        $router->post('/events/{event_id}/attendees/{attendee_short_id}/details', SaveTransferredHolderDetailsPublicAction::class)
            ->middleware('throttle:self-service-edit');
        // The participant shares their Garmin LiveTrack link with the organizer, from their ticket.
        $router->get('/events/{event_id}/attendees/{attendee_short_id}/live-track', GetAttendeeLiveTrackPublicAction::class)
            ->middleware('throttle:60,1');
        $router->put('/events/{event_id}/attendees/{attendee_short_id}/live-track', ShareAttendeeLiveTrackPublicAction::class)
            ->middleware('throttle:self-service-edit');
        $router->delete('/events/{event_id}/attendees/{attendee_short_id}/live-track', DeleteAttendeeLiveTrackPublicAction::class)
            ->middleware('throttle:self-service-edit');

        // « Mon équipe »: the participant creates or joins a team from their ticket.
        $router->get('/events/{event_id}/attendees/{attendee_short_id}/team', GetAttendeeTeamPublicAction::class)
            ->middleware('throttle:60,1');
        $router->post('/events/{event_id}/attendees/{attendee_short_id}/team', CreateAttendeeTeamPublicAction::class)
            ->middleware('throttle:self-service-edit');
        $router->put('/events/{event_id}/attendees/{attendee_short_id}/team', RenameAttendeeTeamPublicAction::class)
            ->middleware('throttle:self-service-edit');
        $router->delete('/events/{event_id}/attendees/{attendee_short_id}/team', LeaveAttendeeTeamPublicAction::class)
            ->middleware('throttle:self-service-edit');
        $router->post('/events/{event_id}/attendees/{attendee_short_id}/team/join', JoinAttendeeTeamPublicAction::class)
            ->middleware('throttle:self-service-edit');
        $router->put('/events/{event_id}/attendees/{attendee_short_id}/team/leg', SetAttendeeTeamLegPublicAction::class)
            ->middleware('throttle:self-service-edit');
        $router->delete('/events/{event_id}/attendees/{attendee_short_id}/team/members/{member_id}', RemoveAttendeeTeamMemberPublicAction::class)
            ->middleware('throttle:self-service-edit');
        // The page the captain's invite link opens.
        $router->get('/events/{event_id}/teams/invite/{invite_code}', GetTeamInvitePublicAction::class)
            ->middleware('throttle:60,1');

        // A postponed event: the participant who can no longer come cancels and gets refunded
        $router->get('/events/{event_id}/order/{order_short_id}/refund-request', GetRefundRequestPublicAction::class)
            ->middleware('throttle:30,1');
        $router->post('/events/{event_id}/order/{order_short_id}/refund-request', SubmitRefundRequestPublicAction::class)
            ->middleware('throttle:10,1');

        // Waitlist
        $router->post('/events/{event_id}/waitlist', CreateWaitlistEntryActionPublic::class)
            ->middleware('throttle:10,1');
        $router->delete('/events/{event_id}/waitlist/{token}', CancelWaitlistEntryActionPublic::class)
            ->middleware('throttle:10,1');

        // Promo codes
        $router->get('/events/{event_id}/promo-codes/{promo_code}', GetPromoCodePublic::class)
            ->middleware('throttle:10,1');

        // Affiliate partner page
        $router->get('/affiliates/partner/{token}', GetAffiliatePartnerPagePublicAction::class)
            ->middleware('throttle:30,1');

        // Stripe payment gateway
        $router->post('/events/{event_id}/order/{order_short_id}/stripe/payment_intent', CreatePaymentIntentActionPublic::class);
        $router->get('/events/{event_id}/order/{order_short_id}/stripe/payment_intent', GetPaymentIntentActionPublic::class);

        // Questions
        $router->get('/events/{event_id}/questions', GetQuestionsPublicAction::class);

        // Webhooks
        $router->post('/webhooks/stripe', StripeIncomingWebhookAction::class);

        // Check-In
        // Only the list metadata is readable without the door code, so the scanner app can name the
        // list it is asking a PIN for. Everything that exposes attendees or mutates check-ins is
        // behind 'check-in.pin', and all of it is rate limited.
        $router->get('/check-in-lists/{check_in_list_short_id}', GetCheckInListPublicAction::class)
            ->middleware('throttle:check-in');

        $router->middleware(['throttle:check-in', 'check-in.pin'])->group(function (Router $router): void {
            $router->get('/check-in-lists/{check_in_list_short_id}/attendees', GetCheckInListAttendeesPublicAction::class);
            $router->get('/check-in-lists/{check_in_list_short_id}/attendees/{attendee_public_id}', GetCheckInListAttendeePublicAction::class);
            $router->post('/check-in-lists/{check_in_list_short_id}/check-ins', CreateAttendeeCheckInPublicAction::class);
            // Le participant qui n'a pas encore signe le fait a l'entree, sur l'appareil du benevole.
            $router->get('/check-in-lists/{check_in_list_short_id}/attendees/{attendee_public_id}/signatures', GetCheckInAttendeeSignaturesPublicAction::class);
            $router->post('/check-in-lists/{check_in_list_short_id}/attendees/{attendee_public_id}/signatures', SignCheckInAttendeeSignaturesPublicAction::class);
            $router->delete('/check-in-lists/{check_in_list_short_id}/check-ins/{check_in_short_id}', DeleteAttendeeCheckInPublicAction::class);

            // Selling at the door. Off unless the organiser enabled it on the list.
            $router->get('/check-in-lists/{check_in_list_short_id}/door-sale-products', GetDoorSaleProductsPublicAction::class);
            $router->post('/check-in-lists/{check_in_list_short_id}/door-sales', CreateDoorSalePublicAction::class);
        });

        // Color themes
        $router->get('/color-themes', GetColorThemesAction::class);

        // Wallet passes (Apple, Google) of a paid order
        $router->get('/events/{event_id}/order/{order_short_id}/wallet/apple', GetAppleWalletPassPublicAction::class)
            ->middleware('throttle:wallet-pass');
        $router->get('/events/{event_id}/attendees/{attendee_short_id}/wallet/apple', GetAttendeeAppleWalletPassPublicAction::class)
            ->middleware('throttle:wallet-pass');
        $router->get('/events/{event_id}/order/{order_short_id}/wallet/google', GetGoogleWalletPassPublicAction::class)
            ->middleware('throttle:wallet-pass');

        // What iPhones call to keep a pass up to date; the paths after the prefix are Apple's.
        $router->prefix('/wallet/apple/v1')->middleware('throttle:wallet-web-service')->group(function (Router $router): void {
            $router->get('/devices/{device_library_identifier}/registrations/{pass_type_identifier}', GetUpdatedAppleWalletPassesAction::class);
            $router->post('/devices/{device_library_identifier}/registrations/{pass_type_identifier}/{serial_number}', RegisterAppleWalletDeviceAction::class);
            $router->delete('/devices/{device_library_identifier}/registrations/{pass_type_identifier}/{serial_number}', UnregisterAppleWalletDeviceAction::class);
            $router->get('/passes/{pass_type_identifier}/{serial_number}', GetLatestAppleWalletPassAction::class);
            $router->post('/log', LogAppleWalletErrorsAction::class);
        });

        // Ticket Lookup
        $router->post('/ticket-lookup', SendTicketLookupEmailAction::class);
        // The emailed link is swapped for an HttpOnly cookie; the orders are read with that cookie only.
        $router->get('/ticket-lookup', GetTicketLookupOrdersAction::class);
        $router->delete('/ticket-lookup/session', CloseTicketLookupSessionAction::class);
        $router->post('/ticket-lookup/{token}/session', OpenTicketLookupSessionAction::class)->middleware('throttle:self-service-email');

        // Self-service order and attendee edits
        $router->prefix('/events/{event_id}/order/{order_short_id}')->group(function (Router $router): void {
            $router->patch('/', EditOrderPublicAction::class)->middleware('throttle:self-service-edit');
            $router->patch('/platform-contribution', SetPlatformContributionAction::class)->middleware('throttle:self-service-edit');
            $router->post('/resend-confirmation', ResendOrderConfirmationPublicAction::class)->middleware('throttle:self-service-email');

            $router->patch('/attendees/{attendee_short_id}', EditAttendeePublicAction::class)->middleware('throttle:self-service-edit');
            $router->post('/attendees/{attendee_short_id}/resend-ticket', ResendAttendeeTicketPublicAction::class)->middleware('throttle:self-service-email');
        });

        // Sitemap
        $router->get('/sitemap.xml', GetSitemapIndexAction::class);
        $router->get('/sitemap-events-{page}.xml', GetSitemapEventsAction::class)->where('page', '[0-9]+');
        $router->get('/sitemap-organizers-{page}.xml', GetSitemapOrganizersAction::class)->where('page', '[0-9]+');
    }
);

include_once __DIR__ . '/mail.php';
