@extends('layouts.app')
@section('title', isset($ticket) ? 'Ticket #'.$ticket->id : 'Tickets')
@section('main-class', 'ticket-workspace')
@section('content')
<div id="ticket-app" data-api="{{ route('tickets.api.index', absolute: false) }}" data-id="{{ $ticket->id ?? '' }}">
    <p id="ticket-startup">Loading ticket interface…</p>
    <section v-cloak>
        <p v-if="error" role="alert" class="errors" v-text="error"></p>
        <p v-if="notice" role="status" v-text="notice"></p>
        <fieldset :disabled="busy || loading">
            <template v-if="!id">
                <label>Status <select v-model="status" @change="load(1)">
                    <option value="">All statuses</option>
                    @foreach (\App\Enums\TicketStatus::cases() as $status)
                        <option value="{{ $status->value }}">{{ str($status->value)->replace('_',' ')->headline() }}</option>
                    @endforeach
                </select></label>
            </template>
            <button type="button" @click="load(page)">Refresh</button>
            <p v-if="loading" role="status">Loading tickets…</p>
            <template v-else>
                <p v-if="!items.length && !error">No tickets found.</p>
                <article v-for="item in items" :key="item.id">
                    <h2><a :href="item.detail_url" v-text="'#' + item.id + ' · ' + item.title"></a></h2>
                    <p><span v-text="item.owner"></span> · <time v-text="date(item.created_at)"></time></p>
                    <p><span class="badge" :class="{ rejected: item.status.startsWith('rejected_') }" v-text="item.approval"></span> <span class="badge delivery" v-if="item.delivery" v-text="item.delivery"></span></p>
                    <template v-if="id">
                        <p class="ticket-text" v-text="item.description"></p>
                        <a :href="item.attachment_url" v-text="'Download ' + item.attachment_name"></a>
                        <h3>Status history</h3>
                        <ol><li v-for="entry in item.history" :key="entry.id">
                            <strong v-text="label(entry.status)"></strong> · <span v-text="entry.actor"></span> · <time v-text="date(entry.at)"></time>
                            <p v-if="entry.reason" v-text="entry.reason"></p>
                        </li></ol>
                        <template v-if="item.attempts">
                            <h3>Delivery attempts</h3>
                            <p v-if="!item.attempts.length">No attempts yet.</p>
                            <ol v-else class="attempt-log">
                                <li v-for="attempt in item.attempts" :key="attempt.attempt_number">
                                    <div class="attempt-summary">
                                        <strong v-text="'Attempt #' + attempt.attempt_number"></strong>
                                        <span class="attempt-outcome" :class="{ failed: !attempt.successful }"
                                              v-text="attempt.successful ? 'Successful' : 'Failed'"></span>
                                        <span v-text="attempt.http_status == null ? 'No HTTP response' : 'HTTP ' + attempt.http_status"></span>
                                    </div>
                                    <time :datetime="attempt.attempted_at" v-text="date(attempt.attempted_at)"></time>
                                    <p v-if="attempt.response_message || attempt.error_message"
                                       v-text="attempt.response_message || attempt.error_message"></p>
                                </li>
                            </ol>
                        </template>
                    </template>
                    @can('bulkApprove', \App\Models\Ticket::class)
                        <label v-if="!id && item.can_approve"><input type="checkbox" v-model="selected" :value="item.id"> Select for bulk approval</label>
                    @endcan
                    <button v-if="item.can_approve" @click="review('approve',item)">Approve</button>
                    <button class="reject-button" v-if="item.can_reject" @click="review('reject',item)">Reject</button>
                </article>
                <button v-if="selected.length" @click="review('bulk-approve')" v-text="'Approve selected (' + selected.length + ')'"></button>
                <div v-if="!id && pages > 1">
                    <button :disabled="page <= 1" @click="load(page-1)">Previous</button>
                    <span v-text="'Page ' + page + ' of ' + pages"></span>
                    <button :disabled="page >= pages" @click="load(page+1)">Next</button>
                </div>
            </template>
        </fieldset>
    </section>
</div>
<script defer src="https://cdn.jsdelivr.net/npm/vue@3.5.47/dist/vue.global.prod.js"></script>
<script defer src="{{ asset('js/tickets.js') }}"></script>
@endsection
