
<section
    data-admin-page="activity"
    data-title="Activity History"
    data-description="Review administrative changes without altering past logs."
    data-activity-url="{{ route('admin.activity.data') }}"
    hidden
>
    {{-- Activity Filters --}}
    <x-admin.panel title="Filter Activity">
        <div class="ts-report-filters">

            <x-admin.field
                label="From Date"
                name="activity-start"
                type="date"
                :required="false"
            />

            <x-admin.field
                label="To Date"
                name="activity-end"
                type="date"
                :required="false"
            />

            <x-admin.field
                label="Account"
                name="activity-account"
                type="select"
                :required="false"
            >
                <option value="">All administrators</option>
            </x-admin.field>

            <x-admin.field
                label="Action"
                name="activity-action"
                type="select"
                :required="false"
            >
                <option value="">All actions</option>
            </x-admin.field>

        </div>

        <p
            id="activity-error"
            class="ts-form-message"
            role="status"
            hidden
        ></p>
    </x-admin.panel>


    {{-- Activity Records --}}
    <x-admin.panel title="Administrative Change Log">

        <p class="ts-muted">
            Actual administrative activities recorded by the system.
            This history is read-only.
        </p>

        <div
    class="table-responsive activity-log-scroll"
    tabindex="0"
    role="region"
    aria-label="Scrollable administrative activity records"
>
            <table class="table ts-table">

                <caption class="visually-hidden">
                    Administrative activity history
                </caption>

                <thead>
                    <tr>
                        <th scope="col">Date &amp; Time</th>
                        <th scope="col">Administrator</th>
                        <th scope="col">Action</th>
                        <th scope="col">Record</th>
                    </tr>
                </thead>

                <tbody id="activity-rows">
                    <tr>
                        <td colspan="4" class="text-center">
                            Activity records will appear here.
                        </td>
                    </tr>
                </tbody>

            </table>
        </div>

        <p
            class="ts-empty"
            id="activity-empty"
            hidden
        >
            No activity matches these filters.
        </p>

        {{-- Pagination --}}
        <div
            id="activity-pagination"
            class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3"
            hidden
        >
            <span
                id="activity-page-info"
                class="ts-muted"
            ></span>

            <div class="d-flex gap-2">
                <button
                    type="button"
                    class="btn btn-outline-secondary btn-sm"
                    id="activity-previous"
                    disabled
                >
                    Previous
                </button>

                <button
                    type="button"
                    class="btn btn-outline-secondary btn-sm"
                    id="activity-next"
                    disabled
                >
                    Next
                </button>
            </div>
        </div>

        <div class="ts-note mt-3">
            <h3>Why keep an activity history?</h3>

            <p>
                Corrections and administrative changes can be reviewed
                later without erasing the record of what happened.
            </p>
        </div>

    </x-admin.panel>
</section>
