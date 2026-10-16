<x-app-layout title="Help">
    <x-page-header
        title="Help & user manual"
        description="A short guide to running the shop. Every screen is covered, with the steps written in order."
    >
        <x-slot name="actions">
            <x-link-button variant="secondary" :href="route('dashboard')">
                <x-icon name="home" class="h-4 w-4" />
                Back to dashboard
            </x-link-button>
        </x-slot>
    </x-page-header>

    @php
        // The manual's table of contents. It doubles as the section list below.
        $chapters = [
            'getting-started' => ['label' => 'Getting started', 'icon' => 'home'],
            'dashboard' => ['label' => 'Dashboard', 'icon' => 'chart-bar'],
            'products' => ['label' => 'Products', 'icon' => 'cube'],
            'stock' => ['label' => 'Stock movements', 'icon' => 'archive-box'],
            'sales' => ['label' => 'Selling at the till', 'icon' => 'shopping-cart'],
            'customers' => ['label' => 'Customers', 'icon' => 'users'],
            'debts' => ['label' => 'Debts', 'icon' => 'banknotes'],
            'suppliers' => ['label' => 'Suppliers', 'icon' => 'truck'],
            'reports' => ['label' => 'Reports', 'icon' => 'chart-bar'],
            'settings' => ['label' => 'Settings', 'icon' => 'cog'],
            'printing' => ['label' => 'Printing &amp; backups', 'icon' => 'printer'],
        ];
    @endphp

    {{-- Table of contents --}}
    <x-card title="What is in this guide" description="Tap a chapter to jump straight to it." class="mb-6">
        <nav aria-label="Manual contents">
            <ul class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($chapters as $id => $chapter)
                    <li>
                        <a
                            href="#{{ $id }}"
                            class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800"
                        >
                            <x-icon :name="$chapter['icon']" class="h-4 w-4 text-emerald-600" />
                            {!! $chapter['label'] !!}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </x-card>

    <div class="space-y-6">
        {{-- Getting started ------------------------------------------------ --}}
        <x-card id="getting-started" title="1. Getting started" description="Signing in and knowing who can do what.">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="lg:col-span-2">
                    <ol class="list-decimal space-y-2 pl-5 text-sm text-slate-700">
                        <li>Open the site and sign in with the email and password your administrator gave you.</li>
                        <li>The first time, an administrator signs in with <strong>admin@balsheet.test</strong> and the password <strong>password</strong>. Change it straight away on the <em>Profile</em> screen.</li>
                        <li>Use the menu on the left to move between screens. On a phone, tap the menu button in the top-left corner.</li>
                    </ol>

                    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-800">Administrator</p>
                            <p class="mt-1 text-xs text-emerald-700">Everything: products, prices, deleting records, suppliers, reports and settings.</p>
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-700">Staff</p>
                            <p class="mt-1 text-xs text-slate-600">Can sell and record stock, but cannot change prices or delete anything.</p>
                        </div>
                    </div>
                </div>

                <x-help-shot title="Sign in" icon="logout">The sign-in screen.</x-help-shot>
            </div>
        </x-card>

        {{-- Dashboard ------------------------------------------------------- --}}
        <x-card id="dashboard" title="2. Dashboard" description="The shop at a glance.">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="lg:col-span-2">
                    <ol class="list-decimal space-y-2 pl-5 text-sm text-slate-700">
                        <li>The four cards at the top show today's sales, today's profit, the number of sales and how many products are running low.</li>
                        <li>The two charts show the week's sales and the month's profit. Hover a bar or point to read the exact figure.</li>
                        <li>The <em>Low stock</em> table lists what to reorder. Tap <em>Restock</em> to jump to that product.</li>
                        <li><em>Recent sales</em> and <em>Outstanding debts</em> tell you what just happened and who still owes money.</li>
                    </ol>
                </div>

                <x-help-shot title="Dashboard" icon="chart-bar">Sales, profit, low stock and debts.</x-help-shot>
            </div>
        </x-card>

        {{-- Products ------------------------------------------------------- --}}
        <x-card id="products" title="3. Products" description="The catalogue of everything the shop sells.">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="lg:col-span-2">
                    <ol class="list-decimal space-y-2 pl-5 text-sm text-slate-700">
                        <li>Open <em>Products</em> and press <strong>Add product</strong>.</li>
                        <li>Type the name, buying price and selling price. Leave the SKU blank and Balsheet makes one for you (PRD-0001, PRD-0002, ...).</li>
                        <li>Set the opening stock. It is recorded as a movement called "Opening stock", so the audit trail starts on day one.</li>
                        <li>Press <strong>Save</strong>. The product now appears on the till.</li>
                        <li>To change a price, open the product and press <strong>Edit</strong>. Only an administrator can change a price.</li>
                        <li>Deleting a product only moves it to the trash. Old receipts keep the product's name and a debt is never broken.</li>
                    </ol>
                </div>

                <x-help-shot title="Products" icon="cube">Your catalogue, with margins and stock.</x-help-shot>
            </div>
        </x-card>

        {{-- Stock ---------------------------------------------------------- --}}
        <x-card id="stock" title="4. Stock movements" description="Receiving, issuing and counting stock.">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="lg:col-span-2">
                    <ol class="list-decimal space-y-2 pl-5 text-sm text-slate-700">
                        <li>Open <em>Stock</em> and press <strong>Record movement</strong>.</li>
                        <li>Search for the product by name, SKU or barcode.</li>
                        <li>Choose the type. <em>Stock in</em> adds units (goods received), <em>Stock out</em> removes them (damage, theft).</li>
                        <li>For a correction, choose <em>Adjustment</em> and either set the new quantity or add/subtract a small difference.</li>
                        <li>Press <strong>Save</strong>. The quantity changes and the movement is written to the ledger forever - movements are never edited or deleted.</li>
                    </ol>
                </div>

                <x-help-shot title="Stock" icon="archive-box">The stock ledger.</x-help-shot>
            </div>
        </x-card>

        {{-- Sales ---------------------------------------------------------- --}}
        <x-card id="sales" title="5. Selling at the till" description="From an empty cart to a printed receipt.">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="lg:col-span-2">
                    <ol class="list-decimal space-y-2 pl-5 text-sm text-slate-700">
                        <li>Open <em>Sales</em> and press <strong>New sale</strong>.</li>
                        <li>Tap or scan products to add them to the cart. The price always comes from the catalogue, never from the keyboard.</li>
                        <li>Pick the customer, or leave it as a walk-in.</li>
                        <li>Add a discount if you need to. The VAT switch is available when the shop is VAT-registered.</li>
                        <li>Choose <strong>Cash</strong>, <strong>M-Pesa</strong> or <strong>Credit</strong> and type what the customer handed over.</li>
                        <li>Press <strong>Complete sale</strong>. Stock comes off and a receipt is shown, ready to print.</li>
                        <li>A <strong>Credit</strong> sale needs a real customer (not a walk-in). It records a debt that the customer can pay off later.</li>
                    </ol>

                    <p class="mt-3 rounded-lg bg-amber-50 p-3 text-xs text-amber-800">
                        A sale can only be cancelled by an administrator, and only while no money has been paid against it.
                    </p>
                </div>

                <x-help-shot title="New sale" icon="shopping-cart">Products on one side, the cart on the other.</x-help-shot>
            </div>
        </x-card>

        {{-- Customers ------------------------------------------------------ --}}
        <x-card id="customers" title="6. Customers" description="Who your regulars are and what they owe.">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="lg:col-span-2">
                    <ol class="list-decimal space-y-2 pl-5 text-sm text-slate-700">
                        <li>Open <em>Customers</em> and press <strong>Add customer</strong>. Only the name is required.</li>
                        <li>Open a customer to see their contact details, sales history and any money they owe.</li>
                        <li>A customer with an unpaid balance cannot be archived until the balance is cleared.</li>
                    </ol>
                </div>

                <x-help-shot title="Customers" icon="users">Your customer book.</x-help-shot>
            </div>
        </x-card>

        {{-- Debts ---------------------------------------------------------- --}}
        <x-card id="debts" title="7. Debts" description="Money owed by credit customers.">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="lg:col-span-2">
                    <ol class="list-decimal space-y-2 pl-5 text-sm text-slate-700">
                        <li>Open <em>Debts</em> to see every unpaid and part-paid balance.</li>
                        <li>Open a debt and press <strong>Record payment</strong>. You can take part of the money now and the rest later.</li>
                        <li>The balance, the status and the customer's total credit update automatically.</li>
                        <li>The <strong>Aging report</strong> groups debts by how long they have been outstanding: current, 31-60 days, 61-90 days and over 90 days.</li>
                    </ol>
                </div>

                <x-help-shot title="Debts" icon="banknotes">What is owed, and how overdue.</x-help-shot>
            </div>
        </x-card>

        {{-- Suppliers ------------------------------------------------------ --}}
        <x-card id="suppliers" title="8. Suppliers" description="Where your stock comes from.">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="lg:col-span-2">
                    <ol class="list-decimal space-y-2 pl-5 text-sm text-slate-700">
                        <li>Open <em>Suppliers</em> and press <strong>Add supplier</strong>.</li>
                        <li>Link a product to a supplier on the product's own form.</li>
                        <li>A supplier's page lists the products you buy from them and the value of stock you have received.</li>
                        <li>A supplier cannot be deleted while products still point at them. Reassign those products first.</li>
                    </ol>

                    <p class="mt-3 text-xs text-slate-500">Suppliers are an administrator-only area.</p>
                </div>

                <x-help-shot title="Suppliers" icon="truck">Your suppliers and their purchases.</x-help-shot>
            </div>
        </x-card>

        {{-- Reports -------------------------------------------------------- --}}
        <x-card id="reports" title="9. Reports" description="Five reports, each filterable by date and exportable.">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="lg:col-span-2">
                    <ol class="list-decimal space-y-2 pl-5 text-sm text-slate-700">
                        <li>Open <em>Reports</em> and choose one: Daily Sales, Inventory &amp; Low Stock, Profit &amp; Margin, Purchases by Supplier or Sales by Cashier.</li>
                        <li>Set the date range at the top and press <strong>Apply</strong>. A summary, a table and a chart update together.</li>
                        <li>Press <strong>Export CSV</strong> to download exactly what you are looking at, ready for Excel.</li>
                        <li>Press <strong>Print</strong> for a clean, paper-friendly copy with no menu.</li>
                    </ol>
                </div>

                <x-help-shot title="Reports" icon="chart-bar">Reports desk.</x-help-shot>
            </div>
        </x-card>

        {{-- Settings ------------------------------------------------------- --}}
        <x-card id="settings" title="10. Settings" description="Administrators only.">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="lg:col-span-2">
                    <ol class="list-decimal space-y-2 pl-5 text-sm text-slate-700">
                        <li><strong>Business</strong>: the name, address, phone, email and logo that print on receipts.</li>
                        <li><strong>Tax</strong>: the VAT rate (16% in Kenya) and whether the shop is VAT-registered.</li>
                        <li><strong>Inventory</strong>: the default reorder level and the shop-wide low stock threshold.</li>
                        <li><strong>Receipt</strong>: the footer message and whether to print the logo.</li>
                        <li><strong>Users</strong>: change a role or switch a staff account off. A switched-off account cannot sign in.</li>
                        <li><strong>Bulk delete</strong>: clear out several products, customers or suppliers at once. A customer who still owes money, or a supplier still attached to products, is skipped and told why.</li>
                        <li><strong>Backup</strong>: press <strong>Download database</strong> to save a full SQL copy of the shop.</li>
                    </ol>
                </div>

                <x-help-shot title="Settings" icon="cog">Tax, inventory, receipts, users, bulk delete and backups.</x-help-shot>
            </div>
        </x-card>

        {{-- Printing ------------------------------------------------------- --}}
        <x-card id="printing" title="11. Printing & backups" description="Paper receipts and safe copies of your data.">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="lg:col-span-2">
                    <ol class="list-decimal space-y-2 pl-5 text-sm text-slate-700">
                        <li>Open any receipt and press <strong>Print</strong>. The menu and buttons disappear from the paper copy.</li>
                        <li>Reports print the same way: only the numbers, never the navigation.</li>
                        <li>Download a database backup regularly and keep the file somewhere other than the shop's computer - an email to yourself or a USB stick is fine.</li>
                        <li>If something ever goes wrong, hand the backup file to a developer and everything from that moment can be restored.</li>
                    </ol>

                    <p class="mt-3 rounded-lg bg-slate-50 p-3 text-xs text-slate-600">
                        On a server with a command line, the same backup is written with
                        <code class="rounded bg-white px-1.5 py-0.5 font-mono text-slate-800 ring-1 ring-slate-200">php artisan balsheet:backup</code>.
                    </p>
                </div>

                <x-help-shot title="Receipt" icon="printer">A printable sales receipt.</x-help-shot>
            </div>
        </x-card>
    </div>
</x-app-layout>
