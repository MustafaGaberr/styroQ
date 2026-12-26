<template>
    <!--begin::Modal-->  
    <div class="modal fade" id="showOrderModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" role="dialog" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl" permission="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Order Details <span v-if="order">#{{ order.id }}</span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div> 
                <div class="modal-body row" v-if="order"> 
                    <div class="col-md-6">
                        <label class="form-label me-1">{{ $t('orders.user') }} : </label> 
                        <b class="text-body">{{ order.fname }} {{ order.lname }}</b>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label me-1">{{ $t('orders.phone') }} : </label> 
                        <b class="text-body">{{ order.phone }}</b>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label me-1">{{ $t('orders.country') }} : </label> 
                        <b class="text-body">{{ order.country ? order.country['name_'+$t('lang')] : '---' }}</b>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label me-1">{{ $t('orders.city') }} : </label> 
                        <b class="text-body">{{ order.city }}</b>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label me-1">{{ $t('orders.payment_status') }} : </label> 
                        <b :class="paymentClass(order.payment_state)">{{ $t('orders.' + (order.payment_state || 'pending')) }}</b>
                        <span v-if="order.is_archived" class="badge bg-secondary ms-2">{{ $t('orders.archived') }}</span>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label me-1">{{ $t('orders.fulfillment_status') }} : </label> 
                        <b :class="fulfillmentClass(order.fulfillment_status)">{{ $t('orders.' + (order.fulfillment_status || 'open')) }}</b>
                    </div>
                    <div class="col-md-6" v-if="order.mf_invoice_id">
                        <label class="form-label me-1">{{ $t('orders.invoice_id') }} : </label> 
                        <b class="text-body">{{ order.mf_invoice_id }}</b>
                    </div>
                    <div class="col-md-6" v-if="order.mf_verified_at">
                        <label class="form-label me-1">{{ $t('orders.verified_at') }} : </label> 
                        <b class="text-body">{{ moment.tz(order.mf_verified_at, 'Etc/GMT').local().format(' YYYY-MM-DD hh:mm A') }}</b>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label me-1">{{ $t('orders.total') }} : </label> 
                        <b class="text-body">KWD </b>
                        <span class="text-success"> {{ Number(order.total).toFixed(3) }}</span>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label me-1">{{ $t('orders.shipping_method') }} : </label> 
                        <b class="text-body"> {{ order.shipping_method ? order.shipping_method['name_'+$t('lang')] : '---' }}</b>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label me-1">{{$t('orders.created_at')}} : </label> 
                        <b class="text-body">{{ moment.tz(order.created_at, 'Etc/GMT').local().format(' YYYY-MM-DD hh:mm A') }}</b>
                    </div>
                    <div class="col-md-12 py-2" style="border: #c9c9c9 solid 1px;border-radius: 4px;">
                        <label class="form-label me-1">{{$t('orders.address')}} : </label> <br>
                        <b class="text-body ms-3">- {{ order.address_1 }}</b>
                        <br>
                        <b v-if="order.address_2" class="text-body ms-3">- {{ order.address_2 }}</b>
                    </div>
                    <div class="col-md-12 py-2 mt-3" style="border: #c9c9c9 solid 1px;border-radius: 4px;">
                        <label class="form-label me-1">{{$t('orders.note')}} : </label> <br>
                        <b class="text-body">{{ order.notes || order.note }}</b>
                    </div>

                    <!-- bootstrap table -->
                    <div class="col-md-12 py-2 mt-3" style="border: #c9c9c9 solid 1px;border-radius: 4px;">
                        <div class="table-responsive">
                            <table class="table table-borderless">
                                <thead>
                                    <tr class="bg-dark-subtle">
                                        <th>#</th>
                                        <th>{{$t('orders.name')}}</th>
                                        <th>{{$t('orders.qty')}}</th>
                                        <th>{{$t('orders.price')}}</th>
                                        <th>{{$t('orders.total')}}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(item, index) in order.details" :key="item.id">
                                        <td>{{ index+1 }}</td>
                                        <td>
                                            <span v-if="item.product">
                                                {{ item.product.name }}
                                            </span>
                                            <span v-else>
                                                {{ "---" }}
                                            </span>
                                        </td>
                                        <td>{{ item.qty }}</td>
                                        <td>KWD {{ Number(item.price).toFixed(3) }}</td>
                                        <td>KWD {{ Number(item.qty*item.price).toFixed(3) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button v-if="order && order.can_reconcile" type="button" class="btn btn-outline-info" @click="reconcile(order)">
                        <i :class="$t('icons.refresh')"></i> {{$t('orders.reconcile')}}
                    </button>
                    <button v-if="order && !order.is_archived" type="button" class="btn btn-outline-warning" @click="archive(order)">
                        <i class="fa-regular fa-box-archive"></i> {{$t('orders.archive')}}
                    </button>
                    <button v-else-if="order" type="button" class="btn btn-outline-success" @click="restore(order)">
                        <i class="fa-solid fa-rotate-left"></i> {{$t('orders.restore')}}
                    </button>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{$t('public.close')}}</button>
                </div>
            </div>
        </div>
    </div>
    <!--end::Modal-->
</template>

<script>
export default {
    props: ['fetchData'],
    data() {
        return {
            order: null,
        }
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
        fulfillmentClass(status) {
            switch (status) {
                case 'delivered': return 'text-success';
                case 'cancelled': return 'text-danger';
                default: return 'text-info';
            }
        },
        requestHeaders() {
            return { headers: { 'Accept-Language': this.$i18n.locale || 'en' } };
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
            return data?.message || this.$t('orders.generic_error');
        },
        show(order_) {
            if (!order_) {
                this.$swal.fire({ icon: 'error', title: this.$t('orders.error'), text: this.$t('orders.generic_error') }); 
                return;
            }
            this.order = order_;
            $('#showOrderModal').modal('show');
        },
        reconcile(order) {
            this.$axios.post(`orders/${order.id}/reconcile`, {}, this.requestHeaders()).then(({ data }) => {
                if (data?.order && this.order && this.order.id === order.id) {
                    this.order = data.order;
                }
                this.$swal.fire(this.$t('public.done'), data?.message || this.$t('public.done'), 'success');
                this.fetchData();
            }).catch((error) => {
                this.$swal.fire({ icon: 'error', title: this.$t('orders.error'), text: this.extractError(error) });
            });
        },
        archive(order) {
            this.$swal.fire({
                title: this.$t('public.warning'),
                text: this.$t('orders.confirm_archive'),
                confirmButtonText: this.$t('orders.archive'),
                cancelButtonText: this.$t('public.cancel'),
                icon: 'warning',
                showCancelButton: true,
            }).then((result) => {
                if (result.value) {
                    this.$axios.post(`orders/${order.id}/archive`, {}, this.requestHeaders()).then(({ data }) => {
                        if (data?.order && this.order && this.order.id === order.id) {
                            this.order = data.order;
                        }
                        this.$swal.fire(this.$t('public.done'), data?.message || this.$t('public.done'), 'success');
                        $('#showOrderModal').modal('hide');
                        this.fetchData();
                    }).catch((error) => {
                        this.$swal.fire({ icon: 'error', title: this.$t('orders.error'), text: this.extractError(error) });
                    });
                }
            });
        },
        restore(order) {
            this.$swal.fire({
                title: this.$t('public.warning'),
                text: this.$t('orders.confirm_restore'),
                confirmButtonText: this.$t('orders.restore'),
                cancelButtonText: this.$t('public.cancel'),
                icon: 'question',
                showCancelButton: true,
            }).then((result) => {
                if (result.value) {
                    this.$axios.post(`orders/${order.id}/restore`, {}, this.requestHeaders()).then(({ data }) => {
                        if (data?.order && this.order && this.order.id === order.id) {
                            this.order = data.order;
                        }
                        this.$swal.fire(this.$t('public.done'), data?.message || this.$t('public.done'), 'success');
                        $('#showOrderModal').modal('hide');
                        this.fetchData();
                    }).catch((error) => {
                        this.$swal.fire({ icon: 'error', title: this.$t('orders.error'), text: this.extractError(error) });
                    });
                }
            });
        },
        destroy(id) {
            this.$swal.fire({
                title: this.$t('public.warning'),
                text: this.$t('public.areYouSureToDeleteThisItem', { item: this.$t('orders.single') }),
                confirmButtonText: this.$t('public.yes') + " ," + this.$t('public.delete'),
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                cancelButtonText: this.$t('public.cancel'),
                icon: 'warning',
                showCancelButton: true,
            }).then((result) => {
                if (result.value) {
                    this.$axios.delete('orders/' + id, this.requestHeaders()).then(({ data }) => {
                        this.$swal.fire(this.$t('public.done'), data?.message || this.$t('public.deletedSuccessfully'), 'success');
                        this.fetchData();
                    }).catch((error) => {
                        this.$swal.fire({ icon: 'error', title: this.$t('orders.error'), text: this.extractError(error) });
                    });
                }
            });
        },
    },
}
</script>
