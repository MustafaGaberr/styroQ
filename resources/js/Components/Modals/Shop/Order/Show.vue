<template>
    <!--begin::Modal-->  
    <div class="modal fade" id="showOrderModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" role="dialog" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl" permission="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Order Details </h5>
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
                        <b class="text-body">{{order.country['name_'+$t('lang')]}}</b>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label me-1">{{ $t('orders.city') }} : </label> 
                        <b class="text-body">{{order.city}}</b>
                    </div>
                     <div class="col-md-6">
                        <label class="form-label me-1">{{ $t('orders.status') }} : </label> 
                        <b v-if="order.status==0" class="text-warning">{{ $t('orders.pending') }}</b>
                        <b v-else-if="order.status==1" class="text-info">{{ $t('orders.paid') }}</b>
                        <b v-else-if="order.status==2" class="text-success">{{ $t('orders.delivered') }}</b>
                        <b v-else-if="order.status==3" class="text-danger">{{ $t('orders.cancelled') }}</b>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label me-1">{{ $t('orders.total') }} : </label> 
                        <b class="text-body">KWD </b>
                        <span class="text-success"> {{ Number(order.total).toFixed(3) }}</span>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label me-1">{{ $t('orders.shipping_method') }} : </label> 
                        <b class="text-body"> {{ order.shipping_method['name_'+$t('lang')] }}</b>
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
                        <b class="text-body">{{ order.note }}</b>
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
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal" >{{$t('public.close')}}</button>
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
            status: [
            { id: 0, name: 'pending' },
            { id: 1, name: 'Paid' },
            { id: 2, name: 'Delivered' },
            { id: 3, name: 'Cancelled' },
            ],
        }
    }, 
    methods: {
        show(order_) {
            console.log(order_);
            if (!order_) {
                this.$swal.fire({icon: 'error',title: 'Sorry',text: 'An error occurred, please try again',}); 
                return;
            }
            this.order = order_
            $('#showOrderModal').modal('show');
        },
        destroy(id) {
            this.$swal.fire({
                title: 'Warning',text: this.$t('public.areYouSureToDeleteThisItem',{item:this.$t('orders.single')}),
                confirmButtonText: this.$t('public.yes')+" ,"+this.$t('public.delete'),
                confirmButtonColor: '#3085d6',cancelButtonColor: '#d33',
                cancelButtonText: this.$t('public.cancel'),
                icon: this.$t('public.warning'),showCancelButton: true,
            }).then((result) => {
                if (result.value) {
                    this.$axios.delete('orders/'+id).then(response => {
                        this.$swal.fire(this.$t('public.done'), this.$t('public.deletedSuccessfully'), 'success');
                        this.fetchData();
                    }).catch(() => {
                        this.$swal.fire({icon: 'error',title: 'Sorry',text: 'An error occurred, please try again',}); 
                    });
                }
            })
        },
    },
}
</script>
