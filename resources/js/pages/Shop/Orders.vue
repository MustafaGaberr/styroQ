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
                                <div class=" row mb-3">
                                    <div class="col-md-3 mt-3">
                                        <label>{{$t('public.search')}}</label>
                                        <input type="text" v-model="filter.search" class="form-control">
                                    </div> 
                                    <div class="col-md-3 mt-3">
                                        <label>{{$t('orders.status')}}</label>
                                        <v-select :options="status" label="name" :reduce="val => val.id" :clearable="true" 
                                            :searchable="false" v-model="filter.status" class="vselect p-0" style="width: 100%;">
                                        </v-select>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <button @click="fetchData()" type="button" class="btn btn-outline-info me-2" style="margin-top: 45px">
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
                                            {{row.fname}} {{row.lname}} ( <span class="text-body">{{ row.phone }}</span> )
                                            <br><span class="text-info">{{ row.email }}</span>
                                        </TableBody>
                                        <TableBody>
                                            <b>
                                                {{ row.shipping_method ? row.shipping_method.name_en : "---" }}
                                            </b>
                                            <br>
                                           <span class="text-info">KWD {{ row.shipping_method ? row.shipping_method.cost : "0.00" }}</span>
                                        </TableBody>
                                        <TableBody>
                                            {{row.details.length}} <b>Item{{ row.details.length > 1 ? 's' : '' }}</b>
                                            <br>
                                            <span class="text-info">KWD {{ Number(row.total).toFixed(3) }}</span>
                                        </TableBody>
                                        <TableBody>
                                            {{row.country['name_'+$t('lang')]}} <br>
                                            {{row.city}}
                                        </TableBody>
                                        <TableBody>
                                            <span v-if="row.status==0" class="text-warning">{{ $t('orders.pending') }}</span>
                                            <span v-else-if="row.status==1" class="text-info">{{ $t('orders.paid') }}</span>
                                            <span v-else-if="row.status==2" class="text-success">{{ $t('orders.delivered') }}</span>
                                            <span v-else-if="row.status==3" class="text-danger">{{ $t('orders.cancelled') }}</span>
                                        </TableBody>
                                        <TableBody>{{ moment.tz(row.created_at, 'Etc/GMT').local().format(' YYYY-MM-DD hh:mm A') }}</TableBody>
                                        
                                        <TableBody>
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                    <i class="mdi mdi-chevron-down"></i> {{$t('public.more')}}
                                                </button>
                                                <div class="dropdown-menu" style="min-width: 120px;">
                                                    <a @click="$refs.ShowModal.show(row)" class="dropdown-item dropdownItem" href="javascript:;">
                                                        <i :class="$t('icons.show')"></i> {{$t('public.show')}}
                                                    </a>
                                                    <a @click="$refs.FormModal.edit(row)" class="dropdown-item dropdownItem" href="javascript:;">
                                                        <i :class="$t('icons.edit')"></i> {{$t('public.edit')}}
                                                    </a>
                                                    <a @click="$refs.ShowModal.destroy(row.id)" class="dropdown-item dropdownItem" href="javascript:;">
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

///////////////////////////////
export default {
    components: { LayoutDefault,ShowModal,FormModal,DataTable,TableBody,TableHead,TableBodyCell },
    setup() { return { Tr } },
    data() {
        return { 
            filter: {
                status:null,
                search:null,
            },
            status: [
            { id: 0, name: 'pending' },
            { id: 1, name: 'Paid' },
            { id: 2, name: 'Delivered' },
            { id: 3, name: 'Cancelled' },
            ],
            orders: [],
            pagination:{page:1,total:1},
            loader: false
        }
    },
    methods: {
        fetchData(query) {
            this.orders = [];
            this.loader = true;
            let rData = { params: { page: query?query.page:this.pagination.page,filter:this.filter } };
            this.$axios.get('orders', rData).then(({ data }) => {
                this.orders = data.success.orders.data;
                this.pagination.page=data.success.orders.current_page
                this.pagination.total=data.success.orders.total
                if(!data.success.orders.data.length&&rData.params.page!=1){this.fetchData({page:1})}
            }).finally(() => this.loader = false);;
        },
        clearFilter() {
            this.filter={
                status:null,
                search:null,
            }
            this.fetchData({page:1})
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