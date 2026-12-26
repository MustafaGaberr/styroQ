<template>
    <!--begin::Modal-->  
    <div class="modal fade" id="orderModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" role="dialog" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <form @submit.prevent="update()" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{$t('public.editItem',{item:$t('orders.single')})}} <span v-if="order">#{{ order.id }}</span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div> 
                <div class="modal-body row"> 
                    <div class="col-12 mb-2" v-if="errorMessage">
                        <div class="alert alert-danger mb-0 py-2">{{ errorMessage }}</div>
                    </div>
                    <div class="col-12 mb-2" v-if="successMessage">
                        <div class="alert alert-success mb-0 py-2">{{ successMessage }}</div>
                    </div>
                    <div class="col-12 mb-3" v-if="order">
                        <label class="form-label mb-1">{{$t('orders.payment_status')}}</label>
                        <div class="d-flex align-items-center justify-content-between p-2 border rounded">
                            <div>
                                <b :class="paymentClass(order.payment_state)">{{ $t('orders.' + (order.payment_state || 'pending')) }}</b>
                                <div v-if="order.mf_invoice_id" class="small text-muted">
                                    {{$t('orders.invoice_id')}}: {{ order.mf_invoice_id }}
                                </div>
                            </div>
                            <button v-if="order.can_reconcile" type="button" class="btn btn-sm btn-outline-info" :disabled="reconciling || saving" @click="reconcilePayment">
                                <i :class="$t('icons.refresh')"></i>
                                {{ reconciling ? $t('orders.reconciling') : $t('orders.reconcile') }}
                            </button>
                        </div>
                        <small class="text-muted d-block mt-1">{{$t('orders.reconcile_hint')}}</small>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">{{$t('orders.fulfillment_status')}}</label>
                        <v-select :options="fulfillmentOptions" label="name" :reduce="val => val.id" :clearable="false" 
                            :searchable="false" v-model="fulfillment_status" class="vselect p-0" style="width: 100%;">
                        </v-select>
                    </div>
                </div> 
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{$t('public.close')}}</button>
                    <button type="submit" class="btn btn-primary" :disabled="saving || reconciling">{{$t('public.edit')}}</button>
                </div>
            </form>
        </div>
    </div>
    <!--end::Modal-->
</template>

<script>
export default {
    props: ['fetchData','categories'],
    data() {
        return {
            order: null,
            orderId: null,
            fulfillment_status: 'open',
            saving: false,
            reconciling: false,
            errorMessage: null,
            successMessage: null,
        };
    },
    computed: {
        fulfillmentOptions() {
            return [
                { id: 'open', name: this.$t('orders.open') },
                { id: 'delivered', name: this.$t('orders.delivered') },
                { id: 'cancelled', name: this.$t('orders.cancelled') },
            ];
        },
    },
    methods: {
        paymentClass(state) {
            switch (state) {
                case 'paid': return 'text-success';
                case 'failed': return 'text-danger';
                case 'expired': return 'text-secondary';
                case 'cancelled': return 'text-danger';
                case 'legacy_unknown': return 'text-muted';
                default: return 'text-warning';
            }
        },
        extractError(error) {
            const data = error?.response?.data;
            const locale = this.$i18n.locale || 'en';
            if (locale.startsWith('ar') && data?.message_ar) {
                return data.message_ar;
            }
            if (!locale.startsWith('ar') && data?.message_en) {
                return data.message_en;
            }
            if (data?.message) {
                return data.message;
            }
            if (data?.errors) {
                const first = Object.values(data.errors)[0];
                if (Array.isArray(first) && first.length) {
                    return first[0];
                }
            }
            return this.$t('orders.generic_error');
        },
        edit(order) {
            this.order = order;
            this.orderId = order.id;
            this.fulfillment_status = order.fulfillment_status || 'open';
            this.errorMessage = null;
            this.successMessage = null;
            $('#orderModal').modal('show');
        },
        reconcilePayment() {
            if (!this.orderId || this.reconciling) return;
            this.reconciling = true;
            this.errorMessage = null;
            this.successMessage = null;
            this.$axios.post(`orders/${this.orderId}/reconcile`, {}, {
                headers: { 'Accept-Language': this.$i18n.locale || 'en' },
            }).then(({ data }) => {
                if (data?.order) {
                    this.order = data.order;
                    this.fulfillment_status = data.order.fulfillment_status || 'open';
                }
                this.successMessage = data?.message || this.$t('public.done');
                this.fetchData();
            }).catch((error) => {
                this.errorMessage = this.extractError(error);
            }).finally(() => {
                this.reconciling = false;
            });
        },
        update() {
            if (!this.orderId || this.saving) return;
            this.saving = true;
            this.errorMessage = null;
            this.successMessage = null;
            this.$axios.put(`orders/${this.orderId}`, {
                fulfillment_status: this.fulfillment_status,
            }, {
                headers: { 'Accept-Language': this.$i18n.locale || 'en' },
            }).then(({ data }) => {
                this.fetchData();
                $('#orderModal').modal('hide');
                this.$swal.fire({
                    icon: 'success',
                    title: this.$t('public.done'),
                    text: data?.message || this.$t('public.done'),
                });
            }).catch((error) => {
                this.errorMessage = this.extractError(error);
            }).finally(() => {
                this.saving = false;
            });
        },
    },
}
</script>
