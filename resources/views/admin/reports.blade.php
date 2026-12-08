
<section
    data-admin-page="reports"
    data-title="Reports and Summaries"
    data-description="Find totals and download records for a selected period."
    data-report-data-url="{{ route('admin.reports.data') }}"
    data-report-export-url="{{ route('admin.reports.export', ['type' => 'TYPE_PLACEHOLDER']) }}"
    data-report-archives-url="{{ route('admin.reports.archives') }}"
    data-report-archive-export-url="{{ route('admin.reports.archives.export', ['year' => 'YEAR_PLACEHOLDER', 'type' => 'TYPE_PLACEHOLDER']) }}"
    hidden
>

    {{-- YEAR-END WARNING --}}
    <div
        id="report-year-end-warning"
        class="alert alert-warning"
        role="alert"
        hidden
    >
        <h5 class="alert-heading mb-2">
            <i class="bi bi-exclamation-triangle"></i>
            Financial Year Closing Reminder
        </h5>

        <p id="report-year-end-message" class="mb-2"></p>

        <p class="mb-0">
            Please download your Rental Collections and Maintenance Costs
            CSV reports before the financial year closes.
            Archived financial years will become read-only.
        </p>
    </div>

    {{-- REPORT FILTERS --}}
    <x-admin.panel title="Choose Report Period">

        <div class="ts-report-filters">

            <x-admin.field
                label="Start Date"
                name="report-start"
                type="date"
                :required="false"
            />

            <x-admin.field
                label="End Date"
                name="report-end"
                type="date"
                :required="false"
            />

            <x-admin.field
                label="Driver"
                name="report-driver"
                type="select"
                :required="false"
            >
                <option value="">All drivers</option>

                @foreach($reportDrivers as $driver)
                    <option value="{{ $driver->id }}">
                        {{ $driver->user->name ?? 'Unknown Driver' }}

                        @if($driver->archived_at)
                            (Archived)
                        @endif
                    </option>
                @endforeach
            </x-admin.field>

            <x-admin.field
                label="Tricycle"
                name="report-unit"
                type="select"
                :required="false"
            >
                <option value="">All tricycles</option>

                @foreach($reportTricycles as $tricycle)
                    <option value="{{ $tricycle->id }}">
                        {{ $tricycle->unit_number }}
                    </option>
                @endforeach
            </x-admin.field>

        </div>

        <p
            id="report-error"
            class="ts-form-message"
            role="alert"
            hidden
        ></p>

    </x-admin.panel>

    {{-- REPORT METRICS --}}
    <div class="ts-metrics">

        <x-admin.metric
            label="Total Collections"
            value="₱0.00"
            note="Recorded payments only"
            tone="primary"
            value-id="report-collections"
        />

        <x-admin.metric
            label="Total Maintenance Cost"
            value="₱0.00"
            note="Total recorded service costs"
            tone="success"
            value-id="report-maintenance"
        />

        <x-admin.metric
            label="Recorded Assignments"
            value="0"
            note="Assignments within selected period"
            value-id="report-assignments"
        />

    </div>

    {{-- COLLECTION AND MAINTENANCE SUMMARY --}}
    <x-admin.panel title="Simple Collection Summary">

        <p class="ts-muted">
            Review your filtered report figures before exporting them to CSV.
        </p>

        <div
            class="table-responsive"
            tabindex="0"
            role="region"
            aria-label="Scrollable report summaries"
        >

            <table class="table ts-table">

                <caption class="visually-hidden">
                    Filtered rental collection and maintenance cost summaries
                </caption>

                <thead>
                    <tr>
                        <th scope="col">Report Type</th>
                        <th scope="col">Records</th>
                        <th scope="col">Total</th>
                        <th scope="col">Export</th>
                    </tr>
                </thead>

                <tbody>

                    <tr>
                        <th scope="row">Rental Collections</th>

                        <td id="report-payment-count">0</td>

                        <td id="report-payment-total">₱0.00</td>

                        <td>
                            <button
                                type="button"
                                class="ts-text-button"
                                data-export="payments"
                            >
                                Download CSV
                            </button>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Maintenance Costs</th>

                        <td id="report-service-count">0</td>

                        <td id="report-service-total">₱0.00</td>

                        <td>
                            <button
                                type="button"
                                class="ts-text-button"
                                data-export="services"
                            >
                                Download CSV
                            </button>
                        </td>
                    </tr>

                </tbody>

            </table>

        </div>

        <p class="ts-muted mb-0">
            Rental collections include recorded payments only.
            Voided payments are excluded.
            Maintenance costs are based on service records.
            The Driver filter applies to rental collections and assignments;
            maintenance costs are filtered by date and tricycle.
        </p>

    </x-admin.panel>

    {{-- ARCHIVED FINANCIAL YEARS --}}
    <x-admin.panel title="Archived Financial Years">

        <p class="ts-muted">
            View finalized financial summaries and download the original
            yearly collection and maintenance records.
            Archived financial years are read-only.
        </p>

        <p
            id="report-archives-error"
            class="ts-form-message"
            role="alert"
            hidden
        ></p>

        <div
            id="report-archives-loading"
            class="ts-muted"
        >
            Loading archived financial years...
        </div>

        <div
            id="report-archives-empty"
            class="ts-muted"
            hidden
        >
            No financial years have been archived yet.
        </div>

        <div
            id="report-archives-container"
            class="table-responsive"
            tabindex="0"
            role="region"
            aria-label="Archived financial years"
            hidden
        >

            <table class="table ts-table">

                <caption class="visually-hidden">
                    Archived yearly financial summaries and CSV downloads
                </caption>

                <thead>
                    <tr>
                        <th scope="col">Financial Year</th>
                        <th scope="col">Total Collections</th>
                        <th scope="col">Maintenance Costs</th>
                        <th scope="col">Payments</th>
                        <th scope="col">Services</th>
                        <th scope="col">Archived On</th>
                        <th scope="col">Downloads</th>
                    </tr>
                </thead>

                <tbody id="report-archives-rows">
                </tbody>

            </table>

        </div>

    </x-admin.panel>

</section>
