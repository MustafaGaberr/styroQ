<template>
    <layout-default>
        <div class="page-content">
            <div class="container-fluid">
                <ShowModal ref="ShowModal" :fetchData="fetchData" />
                <FormModal ref="FormModal" :fetchData="fetchData" />
                
                <!-- start page title -->
                <div class="row">
                    <div class="col-12">
                        <div class="page-title-box d-flex align-items-center justify-content-between">
                            <h4 class="mb-0">{{$t('orders.title')}} ( {{ pagination.total }} )</h4>
                        </div>
                    </div>
                </div>
                
                <!-- end page title -->
                <div class="row"> 
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-md-3 mt-3">
                                        <label>{{$t('public.search')}}</label>
                                        <input type="text" v-model="filter.search" class="form-control">
                                    </div> 
                                    <div class="col-md-2 mt-3">
                                        <label>{{$t('orders.payment_status')}}</label>
                                        <v-select :options="paymentOptions" label="name" :reduce="val => val.id" :clearable="true" 
                                            :searchable="false" v-model="filter.payment_status" class="vselect p-0" style="width: 100%;">
                                        </v-select>
                                    </div>
                                    <div class="col-md-2 mt-3">
                                        <label>{{$t('orders.fulfillment_status')}}</label>
                                        <v-select :options="fulfillmentOptions" label="name" :reduce="val => val.id" :clearable="true" 
                                            :searchable="false" v-model="filter.fulfillment_status" class="vselect p-0" style="width: 100%;">
                                        </v-select>
                                    </div>
                                    <div class="col-md-2 mt-3">
                                        <label>{{$t('orders.archive_filter')}}</label>
                                        <v-select :options="archiveOptions" label="name" :reduce="val => val.id" :clearable="false" 
                                            :searchable="false" v-model="filter.archived" class="vselect p-0" style="width: 100%;">
                                        </v-select>
                                    </div>
                                    
                                    <div class="col-md-3">
                                        <button @click="fetchData({page: 1})" type="button" class="btn btn-outline-info me-2" style="margin-top: 45px">
                                            <i :class="$t('icons.search')"></i> {{$t('public.search')}}
                                        </button>   
                                        <button @click="clearFilter()" type="button" class="btn btn-outline-warning me-2" style="margin-top: 45px">
                                            <i :class="$t('icons.clear')"></i> {{$t('public.clear')}}
                                        </button>     
                                    </div>     
                                    
                                </div>
                                <DataTable :loading="loader" striped sn :rows="orders" @loadData="fetchData" :pagination="pagination">
                                    <template #thead>
                                        <TableHead>{{$t('orders.user')}}</TableHead>
                                        <TableHead>{{$t('orders.shipping')}}</TableHead>
                                        <TableHead>{{$t('orders.items')}}</TableHead>
                                        <TableHead>{{$t('orders.country')}}</TableHead>
                                        <TableHead>{{$t('orders.status')}}</TableHead>
                                        <TableHead>{{$t('orders.created_at')}}</TableHead>
                                        <TableHead>{{$t('public.options')}}</TableHead>
                                    </template>
                                    <template #tbody="{row}">
                                        <TableBody>
                                            #{{ row.id }} — {{row.fname}} {{row.lname}} ( <span class="text-body">{{ row.phone }}</span> )
                                            <br><span class="text-info">{{ row.email }}</span>
                                        </TableBody>
                                        <TableBody>
                                            <b>
                                                {{ row.shipping_method ? row.shipping_method.name_en : "---" }}
                                            </b>
                                            <br>
                                            <span class="text-info">KWD {{ row.payment_shipping ?? (row.shipping_method ? row.shipping_method.cost : "0.000") }}</span>
                                        </TableBody>
                                        <TableBody>
                                            {{row.details.length}} <b>Item{{ row.details.length > 1 ? 's' : '' }}</b>
                                            <br>
                                            <span class="text-info">KWD {{ Number(row.total).toFixed(3) }}</span>
                                        </TableBody>
                                        <TableBody>
                                            {{row.country ? row.country['name_'+$t('lang')] : '---'}} <br>
                                            {{row.city}}
                                        </TableBody>
                                        <TableBody>
                                            <div>
                                                <span :class="paymentBadgeClass(row.payment_state)">{{ paymentLabel(row.payment_state) }}</span>
                                            </div>
                                            <div v-if="row.fulfillment_status && row.fulfillment_status !== 'open'" class="small">
                                                <span :class="fulfillmentClass(row.fulfillment_status)">{{ fulfillmentLabel(row.fulfillment_status) }}</span>
                                            </div>
                                            <div v-if="row.is_archived" class="small">
                                                <span class="badge bg-secondary">{{ $t('orders.archived') }}</span>
                                            </div>
                                        </TableBody>
                                        <TableBody>{{ moment.tz(row.created_at, 'Etc/GMT').local().format(' YYYY-MM-DD hh:mm A') }}</TableBody>
                                        
                                        <TableBody>
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                    <i class="mdi mdi-chevron-down"></i> {{$t('public.more')}}
                                                </button>
                                                <div class="dropdown-menu" style="min-width: 150px;">
                                                    <a @click="$refs.ShowModal.show(row)" class="dropdown-item dropdownItem" href="javascript:;">
                                                        <i :class="$t('icons.show')"></i> {{$t('public.show')}}
                                                    </a>
                                                    <a v-if="!row.is_archived" @click="$refs.FormModal.edit(row)" class="dropdown-item dropdownItem" href="javascript:;">
                                                        <i :class="$t('icons.edit')"></i> {{$t('public.edit')}}
                                                    </a>
                                                    <a v-if="row.can_reconcile" @click="$refs.ShowModal.reconcile(row)" class="dropdown-item dropdownItem" href="javascript:;">
                                                        <i :class="$t('icons.refresh')"></i> {{$t('orders.reconcile')}}
                                                    </a>
                                                    <a v-if="!row.is_archived" @click="$refs.ShowModal.archive(row)" class="dropdown-item dropdownItem" href="javascript:;">
                                                        <i class="fa-regular fa-box-archive"></i> {{$t('orders.archive')}}
                                                    </a>
                                                    <a v-else @click="$refs.ShowModal.restore(row)" class="dropdown-item dropdownItem" href="javascript:;">
                                                        <i class="fa-solid fa-rotate-left"></i> {{$t('orders.restore')}}
                                                    </a>
                                                    <a @click="$refs.ShowModal.destroy(row.id)" class="dropdown-item dropdownItem text-danger" href="javascript:;">
                                                        <i :class="$t('icons.delete')"></i> {{$t('public.delete')}}
                                                    </a>
                                                </div>
                                            </div>
                                        </TableBody>
                                    </template>
                                    <template #empty>
                                        <TableBodyCell colspan="7">
                                            <p class="card-title-desc mt-4" style="text-align: center;">{{$t('public.dataNotFound')}}</p>
                                        </TableBodyCell>
                                    </template>
                                </DataTable>
                            </div>
                        </div>
                    </div>
                    <!-- end col -->
                </div>
                <!-- end row -->
            </div>
            <!-- container-fluid -->
        </div>
    </layout-default>
</template>
<script>
import LayoutDefault from '../../layouts/App.vue';
import { DataTable,TableBody,TableHead,TableBodyCell } from "@jobinsjp/vue3-datatable"
import "@jobinsjp/vue3-datatable/dist/style.css"
import Tr from "@/src/i18n/translation"
import ShowModal from '../../Components/Modals/Shop/Order/Show.vue';
import FormModal from '../../Components/Modals/Shop/Order/Status.vue';

export default {
    components: { LayoutDefault,ShowModal,FormModal,DataTable,TableBody,TableHead,TableBodyCell },
    setup() { return { Tr } },
    data() {
        return { 
            filter: {
                payment_status: null,
                fulfillment_status: null,
                archived: 'active',
                search: null,
            },
            orders: [],
            pagination:{page:1,total:1},
            loader: false
        }
    },
    computed: {
        paymentOptions() {
            return [
                { id: 'pending', name: this.$t('orders.pending') },
                { id: 'paid', name: this.$t('orders.paid') },
                { id: 'failed', name: this.$t('orders.failed') },
                { id: 'expired', name: this.$t('orders.expired') },
                { id: 'cancelled', name: this.$t('orders.cancelled') },
                { id: 'legacy_unknown', name: this.$t('orders.legacy_unknown') },
            ];
        },
        fulfillmentOptions() {
            return [
                { id: 'open', name: this.$t('orders.open') },
                { id: 'delivered', name: this.$t('orders.delivered') },
                { id: 'cancelled', name: this.$t('orders.cancelled') },
            ];
        },
        archiveOptions() {
            return [
                { id: 'active', name: this.$t('orders.active_orders') },
                { id: 'archived', name: this.$t('orders.archived_orders') },
                { id: 'all', name: this.$t('orders.all_orders') },
            ];
        },
    },
    methods: {
        paymentLabel(state) {
            return this.$t('orders.' + (state || 'pending'));
        },
        paymentBadgeClass(state) {
            switch (state) {
                case 'paid': return 'text-success fw-semibold';
                case 'failed': return 'text-danger fw-semibold';
                case 'expired': return 'text-secondary fw-semibold';
                case 'cancelled': return 'text-danger';
                case 'legacy_unknown': return 'text-muted';
                default: return 'text-warning fw-semibold';
            }
        },
        fulfillmentLabel(status) {
            return this.$t('orders.' + (status || 'open'));
        },
        fulfillmentClass(status) {
            switch (status) {
                case 'delivered': return 'badge bg-success-subtle text-success';
                case 'cancelled': return 'badge bg-danger-subtle text-danger';
                default: return 'badge bg-info-subtle text-info';
            }
        },
        fetchData(query) {
            this.orders = [];
            this.loader = true;
            let rData = {
                params: { page: query ? query.page : this.pagination.page, filter: this.filter },
                headers: { 'Accept-Language': this.$i18n.locale || 'en' },
            };
            this.$axios.get('orders', rData).then(({ data }) => {
                this.orders = data.success.orders.data;
                this.pagination.page = data.success.orders.current_page;
                this.pagination.total = data.success.orders.total;
                if (!data.success.orders.data.length && rData.params.page != 1) {
                    this.fetchData({ page: 1 });
                }
            }).catch((error) => {
                const msg = error?.response?.data?.message || this.$t('orders.generic_error');
                this.$swal.fire({ icon: 'error', title: this.$t('orders.error'), text: msg });
            }).finally(() => this.loader = false);
        },
        clearFilter() {
            this.filter = {
                payment_status: null,
                fulfillment_status: null,
                archived: 'active',
                search: null,
            };
            this.fetchData({ page: 1 });
        },
    },
}
</script>
<style scoped>
.box{
    overflow-x: auto;
    white-space: pre-wrap;
    word-wrap: break-word;
}
</style>
