# Custom VPS Hosting Platform --- Full Project Plan

**Project:** South African VPS and game-server hosting platform\
**Document type:** Project roadmap and technical implementation plan\
**Status:** Planning / development not yet started\
**Primary objective:** Build a custom WordPress-based hosting management
platform that automates subscriptions, VPS provisioning, game-server
deployment, customer access, and service lifecycle management.

------------------------------------------------------------------------

## 1. Project overview

The platform will use WordPress as the website and account foundation,
Paid Memberships Pro (PMPro) for membership and checkout integration, a
custom WordPress plugin for hosting automation, Proxmox VE for virtual
machine management, and CubeCoders AMP for game-server management.

The system will support two product groups:

1.  **Standard VPS** --- the customer receives a virtual machine and
    manages its operating system and software.
2.  **Game Server VPS** --- the customer purchases a game-hosting
    service. The platform provisions the required compute resources and
    deploys/configures a game-server instance through CubeCoders AMP.

The implementation priority is the underlying logic and reliable
automation. Website design, visual polish, marketing pages, and
non-essential dashboard features come later.

### Existing work

-   WordPress is installed on an Oracle Cloud VM.
-   Elementor is installed / used for the website.
-   Paid Memberships Pro is installed.
-   WHMCS has been ruled out to reduce recurring costs.
-   The hosting automation will be developed in a custom WordPress
    plugin.
-   Proxmox and AMP integrations are planned.

### Confirmed subscription policies

  -----------------------------------------------------------------------
  Policy                              Decision
  ----------------------------------- -----------------------------------
  Grace period after failed renewal   3 days

  Cancellation                        At the end of the paid billing
                                      period

  Data retention after suspension     14 days

  Renewals                            Automatic payment through the
                                      selected gateway, where supported
  -----------------------------------------------------------------------

These policies must be implemented consistently and displayed clearly to
customers before purchase.

------------------------------------------------------------------------

## 2. Target architecture

``` text
Customer
   |
   v
WordPress website
   |
   +-- Paid Memberships Pro
   |      +-- Membership / checkout events
   |      +-- Payment gateway integration
   |
   v
Custom VPS Manager plugin
   |
   +-- Product and package management
   +-- Subscription lifecycle manager
   +-- Invoice and payment records
   +-- Provisioning orchestrator
   +-- Background job queue
   +-- Customer dashboard endpoints
   +-- Administrator tools and audit log
   |
   +------------------------+
   |                        |
   v                        v
Proxmox VE              CubeCoders AMP
   |                        |
   +-- VM lifecycle         +-- AMP API
   +-- Cloud-init           +-- ADS / targets
   +-- VM resources         +-- Deployment templates
   +-- Network/storage      +-- Game instances
```

### Separation of responsibilities

-   **WordPress:** public website, user accounts and application
    hosting.
-   **PMPro:** membership checkout and supported recurring payment
    integration.
-   **Custom plugin:** hosting-specific records, business rules,
    automation and customer/admin interfaces.
-   **Payment gateway:** payment collection and authoritative
    transaction status.
-   **Proxmox:** virtual machines, VM resources and VM lifecycle
    operations.
-   **AMP:** game-server instances, game configuration and game-server
    user access.
-   **Action Scheduler + system cron:** reliable background processing.

The customer-facing interface must never expose Proxmox credentials, AMP
service credentials, API tokens, or privileged infrastructure
operations.

### Infrastructure principle

WordPress and the Proxmox hypervisor should be separate systems in
production. Proxmox should run directly on suitable dedicated hardware,
not inside the production WordPress VM. A local Proxmox lab can be used
for development and integration tests.

------------------------------------------------------------------------

## 3. Product groups and provisioning workflows

### 3.1 Standard VPS

The customer purchases a defined VPS package.

1.  Checkout and payment are confirmed.
2.  The plugin creates the hosting subscription and provisioning job.
3.  The resource allocator checks available capacity.
4.  Proxmox clones an approved Cloud-init template.
5.  CPU, RAM, storage, network and operating-system settings are
    applied.
6.  The VM is started and verified.
7.  VM ID, IP address, package and status are stored.
8.  The customer is given the agreed connection information and
    dashboard controls.

The customer manages the operating system and applications within the
limits of the service terms and package.

### 3.2 Game Server VPS

The customer purchases a game-server package and chooses from the games
and options offered by the business.

1.  Checkout and payment are confirmed.
2.  The plugin creates the hosting subscription and game provisioning
    job.
3.  The resource allocator selects the approved hosting capacity.
4.  The required compute environment is prepared. This may be a
    dedicated VM or an AMP-managed shared target, depending on the final
    architecture and product.
5.  The plugin requests AMP deployment through the supported AMP API /
    ADS workflow.
6.  The correct deployment template and game configuration are applied.
7.  The AMP instance is verified and linked to the customer.
8.  The plugin stores the AMP instance ID, target, game type and panel
    URL.
9.  The customer receives AMP access and game connection information.

**Architecture decision still required:** determine whether each game
customer gets a dedicated Proxmox VM, or whether multiple isolated AMP
instances run on shared AMP-managed game-hosting machines. Investigate
AMP Enterprise / ADS capabilities, security isolation, licensing,
resource allocation and cost before committing to either model.

### 3.3 Product configuration

Each product should define at least:

-   Product name and active status
-   Product type: `standard_vps` or `game_server_vps`
-   Billing amount and billing interval
-   CPU allocation
-   RAM allocation
-   Storage allocation
-   Operating-system or game template
-   Network / bandwidth limits, if applicable
-   Provisioning profile
-   Whether AMP is required
-   Supported game type and configuration options, where applicable
-   Suspension and termination behaviour

Do not hard-code package specifications into provisioning code. Store
configurable product data and validate it before provisioning.

------------------------------------------------------------------------

## 4. Subscription lifecycle and billing rules

### 4.1 Subscription states

Use explicit, documented states. Suggested states:

-   `pending` --- order created, payment not yet confirmed.
-   `active` --- paid and service is enabled.
-   `payment_due` --- renewal is due / payment attempt is in progress.
-   `past_due` --- renewal payment failed or remains unpaid.
-   `cancellation_scheduled` --- cancellation requested for period end.
-   `suspended` --- service is suspended after the grace period or paid
    term expiry.
-   `terminated` --- infrastructure has been deleted after retention
    checks.
-   `failed` --- initial provisioning or another required operation
    failed and needs intervention.

Keep subscription status separate from VM status and AMP instance
status. A subscription may be suspended while the VM and AMP records
remain retained for recovery.

### 4.2 Renewal and failed-payment process

1.  Determine the subscription's next renewal date using the gateway /
    billing integration and the plugin's stored billing record.
2.  Request or receive the recurring payment result through the selected
    gateway integration.
3.  Verify payment server-side with the gateway. A browser redirect
    alone is not proof of payment.
4.  On confirmed success:
    -   Record the transaction once.
    -   Mark the invoice paid.
    -   Extend the paid-through date.
    -   Keep the service active or enqueue restoration if it was
        suspended but retained.
5.  On confirmed failure:
    -   Mark the subscription `past_due`.
    -   Record the failure.
    -   Start the 3-day grace period using a defined timestamp.
    -   Notify the customer and allow gateway retries where supported.
6.  If still unpaid after the full 3-day grace period:
    -   Re-check authoritative payment status.
    -   Suspend the Standard VPS, or suspend the relevant Game Server
        VPS / AMP instance and its compute environment.
    -   Record the suspension timestamp.
    -   Set the 14-day retention expiry.
7.  If payment is received during retention:
    -   Verify the payment.
    -   Cancel pending termination jobs.
    -   Restore the required VM and/or AMP service.
    -   Verify service health before marking it active.
8.  If retention expires without payment or an authorised exception:
    -   Re-check subscription, payment, retention and service state.
    -   Terminate the relevant AMP instance and/or VM in the correct
        order.
    -   Record the result and retain audit history.

**Timing must be precise:** define whether the grace period is exactly
72 hours from the failed renewal timestamp or calendar days in the
configured business timezone. Use UTC timestamps in storage and display
local South African time to customers. The retention period should be
measured from the actual suspension timestamp.

### 4.3 Cancellation

-   Cancellation is scheduled for the end of the already-paid billing
    period.
-   The service remains active until the paid-through timestamp.
-   The customer can revoke a scheduled cancellation before the paid
    period ends, if the business chooses to allow it.
-   At period end, suspend the service and begin the 14-day retention
    period.
-   If the customer does not renew or reactivate within retention,
    terminate the service after final checks.
-   Cancellation is not the same as an immediate payment failure;
    implement and test the two paths separately.

### 4.4 Refunds, chargebacks and manual exceptions

Define explicit policies before launch. The system should support
recording refunds, disputes / chargebacks, manual payment adjustments
and administrator-approved extensions. These actions must be audited and
must not silently rewrite payment history.

------------------------------------------------------------------------

## 5. Database design

Use WordPress database conventions, including the site's configured
table prefix. Create custom tables through plugin activation / versioned
database migrations. Use appropriate indexes, foreign-key-like
identifiers where practical, UTC timestamps, and safe upgrade routines.

Proposed tables:

  -----------------------------------------------------------------------
  Table                               Purpose
  ----------------------------------- -----------------------------------
  `wp_host_products`                  Standard VPS and Game Server VPS
                                      product definitions

  `wp_host_subscriptions`             Customer, product, status, billing
                                      and lifecycle dates

  `wp_host_invoices`                  Amounts, currency, due dates and
                                      invoice status

  `wp_host_payments`                  Gateway transaction references and
                                      verified payment outcomes

  `wp_host_servers`                   Proxmox VM IDs, node, template,
                                      resources and VM status

  `wp_host_amp_instances`             AMP instance IDs, targets, game
                                      type and panel details

  `wp_host_jobs`                      Provisioning, suspension,
                                      restoration and termination jobs

  `wp_host_events`                    Append-oriented audit and lifecycle
                                      event history
  -----------------------------------------------------------------------

The exact schema should be designed before coding. Do not store raw card
data, gateway secrets, Proxmox tokens, AMP passwords or other
credentials in ordinary customer-facing records.

### Important data rules

-   Use stable internal IDs and unique external references.
-   Enforce idempotency for gateway events and provisioning requests.
-   Store payment gateway transaction IDs uniquely where appropriate.
-   Track job attempts, status, errors and retry timing.
-   Keep audit records after a VM or AMP instance is deleted.
-   Avoid storing secrets in logs.
-   Add schema versioning and database migration tests.

------------------------------------------------------------------------

## 6. Custom plugin architecture

Suggested plugin name: `custom-vps-manager`.

Suggested initial structure:

``` text
custom-vps-manager/
├── custom-vps-manager.php
├── uninstall.php
├── readme.txt
├── includes/
│   ├── class-plugin.php
│   ├── class-activator.php
│   ├── class-database.php
│   ├── class-migrations.php
│   ├── class-products.php
│   ├── class-subscriptions.php
│   ├── class-invoices.php
│   ├── class-payments.php
│   ├── class-pmpro-integration.php
│   ├── class-provisioning.php
│   ├── class-proxmox-client.php
│   ├── class-amp-client.php
│   ├── class-job-runner.php
│   ├── class-notifications.php
│   ├── class-audit-log.php
│   └── class-security.php
├── admin/
│   ├── class-admin.php
│   └── views/
├── customer/
│   ├── class-customer-dashboard.php
│   └── views/
├── integrations/
│   ├── pmpro/
│   ├── payment-gateway/
│   ├── proxmox/
│   └── amp/
├── assets/
└── tests/
    ├── unit/
    ├── integration/
    └── end-to-end/
```

This is a proposed structure. Build it incrementally; do not create
empty files for every future feature at the start.

### Design principles

-   Keep business logic separate from WordPress presentation code.
-   Use service classes for PMPro, payment gateway, Proxmox and AMP
    integrations.
-   Use capability checks and nonce verification for admin and customer
    actions.
-   Validate and sanitize all input; escape output.
-   Use least-privilege API credentials.
-   Keep infrastructure credentials server-side.
-   Use a job queue for slow or retryable operations.
-   Make operations idempotent and safe to retry.
-   Log state changes and errors without logging secrets.
-   Provide explicit failure states and administrator recovery tools.

------------------------------------------------------------------------

## 7. Development roadmap

### Phase 1 --- Development environment

-   [ ] Back up the current WordPress website.
-   [ ] Create a staging WordPress copy.
-   [ ] Prepare local development on Windows 11.
-   [ ] Install / configure VS Code and Git.
-   [ ] Create a private Git repository.
-   [ ] Establish local, staging and production configuration.
-   [ ] Create the plugin skeleton.
-   [ ] Confirm activation, deactivation and clean PHP logs.

**Exit criteria:** the plugin can be installed and activated on staging
without errors, and source changes are tracked in Git.

### Phase 2 --- Requirements and database foundation

-   [ ] Confirm the initial VPS packages and game-server products.
-   [ ] Decide which product settings are configurable.
-   [ ] Finalise the subscription state machine.
-   [ ] Define billing, grace and retention timestamp rules.
-   [ ] Design the database schema.
-   [ ] Implement database creation and versioned migrations.
-   [ ] Add product and subscription repositories.
-   [ ] Add audit-event recording.

**Exit criteria:** products and test subscriptions can be created, read
and updated reliably, and migrations work on a clean and upgraded
database.

### Phase 3 --- Subscription engine

-   [ ] Implement subscription creation and activation.
-   [ ] Implement paid-through and next-renewal dates.
-   [ ] Implement invoice creation.
-   [ ] Implement verified payment recording interfaces.
-   [ ] Implement failed-payment and `past_due` handling.
-   [ ] Implement the 3-day grace period.
-   [ ] Implement cancellation at period end.
-   [ ] Implement suspension scheduling.
-   [ ] Implement the 14-day retention period.
-   [ ] Implement restoration after successful payment.
-   [ ] Implement termination eligibility checks.
-   [ ] Implement manual administrator exceptions with audit history.

**Exit criteria:** all subscription transitions work using simulated
payments, without requiring PMPro, a real gateway or Proxmox.

### Phase 4 --- Simulated payments and automated tests

-   [ ] Build a test-only payment simulator, disabled in production.
-   [ ] Simulate successful and failed initial payments.
-   [ ] Simulate successful and failed renewals.
-   [ ] Test payment success during the grace period.
-   [ ] Test payment success after suspension but before retention
    expiry.
-   [ ] Test cancellation and cancellation reversal.
-   [ ] Test exact grace-period and retention boundaries.
-   [ ] Test duplicate payment notifications.
-   [ ] Test delayed and out-of-order events.
-   [ ] Test jobs that fail and are retried.
-   [ ] Test that termination cannot occur early.

**Exit criteria:** automated tests prove that the agreed subscription
rules work, including edge cases.

### Phase 5 --- PMPro integration

-   [ ] Review installed PMPro version and enabled features.
-   [ ] Review available PMPro hooks and supported gateway behaviour.
-   [ ] Map PMPro membership levels to custom hosting products.
-   [ ] Connect successful checkout to hosting order creation.
-   [ ] Synchronise recurring payment events.
-   [ ] Synchronise cancellation events.
-   [ ] Handle membership expiry and failed payment events.
-   [ ] Prevent duplicate subscriptions from repeated hooks.
-   [ ] Test checkout and lifecycle synchronisation on staging.

**Exit criteria:** PMPro events create and update the correct custom
hosting records, while the custom subscription engine remains the source
of hosting lifecycle decisions.

### Phase 6 --- Proxmox test infrastructure and integration

-   [ ] Prepare suitable test hardware.
-   [ ] Install Proxmox VE on bare metal for realistic testing.
-   [ ] Configure management networking, bridges and storage.
-   [ ] Prepare approved Cloud-init templates.
-   [ ] Configure a restricted Proxmox API account and token.
-   [ ] Store credentials securely outside source control.
-   [ ] Implement the Proxmox API client.
-   [ ] Implement VM clone and configuration workflow.
-   [ ] Implement VM start, stop, reboot and status checks.
-   [ ] Implement suspend and restore operations.
-   [ ] Implement VM deletion with final safety checks.
-   [ ] Implement capacity checks and allocation records.
-   [ ] Implement timeout, retry and orphan-VM recovery.
-   [ ] Test Standard VPS provisioning end to end.

**Exit criteria:** a paid test order can create one correctly configured
VM, save its details and manage its lifecycle without duplicate VMs.

### Phase 7 --- AMP research, licensing and test environment

-   [ ] Review official CubeCoders AMP documentation.
-   [ ] Confirm commercial/reseller licensing requirements directly with
    CubeCoders.
-   [ ] Evaluate AMP Enterprise and Application Deployment System (ADS).
-   [ ] Decide between dedicated customer VMs and shared AMP-managed
    targets.
-   [ ] Evaluate tenant isolation, permissions and resource limits.
-   [ ] Prepare an AMP test environment and supported target machines.
-   [ ] Configure deployment templates for initial supported games.
-   [ ] Document AMP API authentication and required permissions.
-   [ ] Confirm how customer accounts and instance ownership are
    managed.
-   [ ] Estimate licence, infrastructure and support costs.

**Exit criteria:** the chosen AMP architecture is documented,
commercially permitted, secure and technically tested before customer
automation is built.

### Phase 8 --- AMP integration and game-server provisioning

-   [ ] Implement a secure AMP API client.
-   [ ] Implement AMP target and instance discovery.
-   [ ] Implement game deployment request workflow.
-   [ ] Implement deployment template selection.
-   [ ] Implement game configuration and resource limits.
-   [ ] Implement customer account / permission assignment.
-   [ ] Store AMP instance and target references.
-   [ ] Retrieve and securely deliver customer panel access.
-   [ ] Implement game-instance status checks.
-   [ ] Implement suspend, restore and terminate operations.
-   [ ] Handle partial deployment and cleanup failures.
-   [ ] Test Game Server VPS provisioning end to end.

**Exit criteria:** a paid test game-server order creates the required
compute environment and AMP instance, links it to the customer, and
supports its lifecycle.

### Phase 9 --- Payment gateway selection and integration

-   [ ] Compare suitable South African gateways, beginning with PayFast
    research.
-   [ ] Verify recurring billing / tokenised payment support for the
    intended business model.
-   [ ] Compare fees, settlement, refunds, disputes and webhook support.
-   [ ] Confirm PMPro compatibility or the required custom gateway
    integration.
-   [ ] Implement server-side payment verification.
-   [ ] Implement webhook signature / authenticity verification.
-   [ ] Implement idempotent event processing.
-   [ ] Implement payment reconciliation for missed notifications.
-   [ ] Implement refund and dispute records.
-   [ ] Test sandbox payments and recurring renewals.

**Exit criteria:** real gateway sandbox events reliably update invoice
and subscription records without duplicate processing. Do not enable
production charges until the full test suite passes.

### Phase 10 --- Background automation and operations

-   [ ] Integrate Action Scheduler for background jobs.
-   [ ] Configure a real server cron trigger.
-   [ ] Schedule renewal and overdue checks.
-   [ ] Schedule grace-period expiry checks.
-   [ ] Schedule suspension jobs.
-   [ ] Schedule retention and termination checks.
-   [ ] Add retry and backoff policies.
-   [ ] Add job locking to prevent concurrent duplicate execution.
-   [ ] Add reconciliation jobs for PMPro, gateway, Proxmox and AMP.
-   [ ] Add administrator alerts for persistent failures.
-   [ ] Test behaviour during website, gateway and infrastructure
    downtime.

**Exit criteria:** scheduled jobs execute reliably even when the website
receives little traffic, and failed jobs can be inspected and safely
retried.

### Phase 11 --- Customer dashboard

-   [ ] List customer products and services.
-   [ ] Show Standard VPS details and status.
-   [ ] Show game-server details and AMP panel access.
-   [ ] Show IP address and connection details.
-   [ ] Add authorised start, stop and restart controls.
-   [ ] Show subscription status and next renewal.
-   [ ] Show invoices and payment history.
-   [ ] Add cancellation request and cancellation status.
-   [ ] Show suspension and retention notices.
-   [ ] Enforce ownership checks on every customer action.

**Exit criteria:** customers can view and manage only their own services
and subscription information.

### Phase 12 --- Administrator dashboard

-   [ ] List customers and hosting products.
-   [ ] List subscriptions, invoices and payment records.
-   [ ] List Proxmox VMs and AMP instances.
-   [ ] View provisioning and background job queues.
-   [ ] Inspect errors and audit events.
-   [ ] Retry or cancel eligible jobs.
-   [ ] Manually suspend and restore services.
-   [ ] Apply authorised billing extensions and exceptions.
-   [ ] Manage products and provisioning profiles.
-   [ ] Require appropriate WordPress capabilities for every
    administrative action.

**Exit criteria:** administrators can operate and troubleshoot the
platform without direct database edits for routine tasks.

### Phase 13 --- Security, backup and end-to-end testing

-   [ ] Review WordPress, PHP and server security.
-   [ ] Restrict Proxmox and AMP management network access.
-   [ ] Rotate and protect API credentials.
-   [ ] Test customer-to-customer access isolation.
-   [ ] Test API authorisation and request validation.
-   [ ] Test duplicate and forged webhooks.
-   [ ] Test VM and AMP provisioning failures.
-   [ ] Test payment recovery and cancellation edge cases.
-   [ ] Test backup and restore of WordPress database and plugin
    configuration.
-   [ ] Define VM and game data backup responsibilities.
-   [ ] Test restoration from backups.
-   [ ] Verify deletion and data-retention policies.
-   [ ] Perform a full Standard VPS purchase-to-termination test.
-   [ ] Perform a full Game Server VPS purchase-to-termination test.

**Exit criteria:** security, recovery, billing and service lifecycle
tests pass; known limitations are documented.

### Phase 14 --- Production deployment and launch

-   [ ] Finalise production hardware and network design.
-   [ ] Configure production Proxmox and storage.
-   [ ] Configure production AMP and valid commercial licensing.
-   [ ] Configure production payment gateway credentials.
-   [ ] Deploy the reviewed plugin release.
-   [ ] Configure monitoring, alerts and backups.
-   [ ] Configure customer support and incident procedures.
-   [ ] Publish service terms, acceptable use, cancellation and
    data-retention policies.
-   [ ] Run final low-volume production verification.
-   [ ] Launch Standard VPS products.
-   [ ] Launch Game Server VPS products.
-   [ ] Monitor provisioning, payment and infrastructure health.

**Exit criteria:** production orders can be paid, provisioned, managed,
renewed, suspended, restored and terminated according to the published
policies.

------------------------------------------------------------------------

## 8. Testing strategy

Testing must be continuous, not postponed until launch.

### Subscription tests

  -----------------------------------------------------------------------
  Scenario                            Expected result
  ----------------------------------- -----------------------------------
  Initial payment succeeds            Subscription activates and
                                      provisioning is queued

  Initial payment fails               No service is provisioned

  Renewal succeeds                    Invoice is paid and paid-through
                                      date advances

  Renewal fails                       Subscription becomes past due and
                                      grace period begins

  Payment succeeds within grace       Service remains active

  Grace period expires unpaid         Service is suspended

  Payment succeeds during retention   Service is restored, if
                                      infrastructure remains recoverable

  Customer cancels                    Service remains active until paid
                                      period ends

  Paid period ends after cancellation Service is suspended and retention
                                      begins

  Retention expires unpaid            Service is terminated after final
                                      checks

  Duplicate gateway event arrives     No duplicate payment or lifecycle
                                      action
  -----------------------------------------------------------------------

### Provisioning tests

-   Proxmox unavailable during provisioning.
-   AMP unavailable during game deployment.
-   VM created but plugin loses connection before recording the result.
-   AMP instance created but customer-linking step fails.
-   Job is retried after timeout.
-   Customer attempts to control another customer's service.
-   Insufficient capacity for the selected package.
-   Payment arrives while suspension or termination job is queued.

### Release rule

Never test destructive termination against production data. Use
disposable test VMs and AMP instances. Require a final server-side
eligibility check immediately before deletion.

------------------------------------------------------------------------

## 9. Security and reliability requirements

These are baseline requirements, not optional polish:

1.  Keep Proxmox and AMP API secrets out of browser code, Git and logs.
2.  Use least-privilege API accounts and restrict management network
    access.
3.  Verify payment status with the gateway server-side.
4.  Verify webhook authenticity and process each event idempotently.
5.  Enforce WordPress capability checks, nonces, input validation and
    output escaping.
6.  Enforce customer ownership checks for every service lookup and
    action.
7.  Queue slow infrastructure operations rather than running them in
    checkout requests.
8.  Make provisioning, suspension, restoration and termination safe to
    retry.
9.  Record state transitions and administrator actions in an audit log.
10. Back up the database and define separate VM / game-data backup
    policies.
11. Reconcile local records with gateway, Proxmox and AMP state.
12. Use explicit confirmation and final checks for destructive
    operations.

------------------------------------------------------------------------

## 10. Decisions still to be finalised

These decisions affect implementation and should be resolved at the
relevant phase:

-   [ ] Exact VPS packages, CPU, RAM, storage and pricing.
-   [ ] Supported operating systems and templates.
-   [ ] Whether game customers receive dedicated VMs or shared
    AMP-managed targets.
-   [ ] Initial supported games and deployment templates.
-   [ ] AMP Enterprise licensing and commercial deployment approval.
-   [ ] Payment gateway and recurring billing method.
-   [ ] Exact billing timezone and grace-period timestamp semantics.
-   [ ] Refund, chargeback and manual-payment policies.
-   [ ] Network design, public IP allocation, firewalling and DDoS
    protection.
-   [ ] Backup frequency, retention and recovery objectives.
-   [ ] Customer access method for Standard VPS (SSH, console,
    credentials and reset process).
-   [ ] Game-server data export and recovery policy.

------------------------------------------------------------------------

## 11. Immediate starting tasks

Do these in order. Do not start Proxmox or AMP integration before the
subscription and product foundation is testable.

1.  Back up the existing WordPress installation.
2.  Create a staging copy for development.
3.  Set up local development on Windows 11 and initialise Git.
4.  Create the `custom-vps-manager` plugin skeleton.
5.  Define the first Standard VPS and Game Server VPS product records.
6.  Finalise the subscription state machine and timestamp rules.
7.  Design and implement the initial database tables.
8.  Build the subscription engine.
9.  Build a test-only payment simulator.
10. Pass the subscription lifecycle tests before connecting PMPro.

### First milestone

A test customer can be assigned either product group, receive a
simulated subscription, and have that subscription progress through
activation, renewal, failed payment, the 3-day grace period, suspension,
14-day retention, restoration or termination. All transitions are
recorded and tested without requiring a live payment gateway, Proxmox or
AMP.

**Development principle:** finish and test one phase before building
dependent phases. Keep the first release focused on correct billing and
reliable automation; add visual design and secondary features after the
core platform works.
