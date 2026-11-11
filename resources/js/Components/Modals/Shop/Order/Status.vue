<template>
    <!--begin::Modal-->  
    <div class="modal fade" id="orderModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" role="dialog" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <form @submit.prevent="form.id ? update() : store()" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{$t('public.editItem',{item:$t('orders.single')})}}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div> 
                <div class="modal-body row"> 
                    <div class="col-12 mt-3">
                        <AlertErrors :form="form" />
                        <span v-if="errors" class="text-danger">{{ errors }}</span>
                    </div> 
                    <div class="col-md-12">
                        <label>{{$t('orders.status')}}</label>
                        <v-select :options="status" label="name" :reduce="val => val.id" :clearable="false" 
                            :searchable="false" v-model="form.status" class="vselect p-0" style="width: 100%;">
                        </v-select>
                    </div>
                </div> 
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal" >{{$t('public.close')}}</button>
                    <button type="submit" class="btn btn-primary" >{{$t('public.edit')}}</button>
                </div>
            </form>
        </div>
    </div>
    <!--end::Modal-->
</template>

<script>
import {Form} from 'vform'
import {HasError,AlertErrors} from 'vform/src/components/bootstrap5'

export default {
    components: {HasError,AlertErrors},
    props: ['fetchData','categories'],
    data() {
        return {
            form: new Form({ 
                id:null,status:0
            }), 
            status: [
            { id: 0, name: 'pending' },
            { id: 1, name: 'Paid' },
            { id: 2, name: 'Delivered' },
            { id: 3, name: 'Cancelled' },
            ],
            errors:null,
        };
    }, 
    methods: {
        edit(order){ 
            this.form.id = order.id;
            this.form.status = order.status;
            $('#orderModal').modal('show');
        },
        update(){
            this.form.put("orders/"+this.form.id).then(({data}) => {
                this.fetchData();
                $('#orderModal').modal('hide');
            })
        },  
    },
}
</script>
