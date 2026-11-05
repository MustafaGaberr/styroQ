<template>
    <layout-default>
        <div class="page-content">
            <div class="container-fluid">
                <FormModal ref="FormModal" :fetchData="fetchData" :categories="categories" />
                
                <!-- start page title -->
                <div class="row">
                    <div class="col-12">
                        <div class="page-title-box d-flex align-items-center justify-content-between">
                            <h4 class="mb-0">{{$t('resources.title')}}</h4>
                            <div class="page-title-right">
                                <button type="button" @click="$refs.FormModal.create()" class="btn btn-success waves-effect waves-light me-2">
                                    + {{$t('public.addNew')}}
                                </button>
                            </div>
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
                                    <div class="col-md-3 mt-3" v-if="categories.length">
                                        <label>{{$t('resources.categories')}}</label>
                                        <v-select :options="categories" label="name" :reduce="val => val.id" :clearable="true" 
                                            :searchable="false" v-model="filter.category_id" class="vselect p-0" style="width: 100%;">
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
                                <DataTable :loading="loader" striped sn :rows="resources" @loadData="fetchData" :pagination="pagination">
                                    <template #thead>
                                        <TableHead>{{$t('resources.name')}}</TableHead>
                                        <TableHead>{{$t('resources.category')}}</TableHead>
                                        <TableHead>{{$t('public.options')}}</TableHead>
                                    </template>
                                    <template #tbody="{row}">
                                        <TableBody v-text="row.name"/>
                                        <TableBody v-text="row.category_name"/>
                                        <TableBody>
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                    <i class="mdi mdi-chevron-down"></i> {{$t('public.more')}}
                                                </button>
                                                <div class="dropdown-menu" style="min-width: 120px;">
                                                    <a :href="'/web_assets/files/'+row.path" target="_blank" class="dropdown-item dropdownItem">
                                                        <i :class="$t('icons.show')"></i> {{ $t('public.show') }}
                                                    </a>
                                                    <a @click="$refs.FormModal.edit(row)" class="dropdown-item dropdownItem" href="javascript:;">
                                                        <i :class="$t('icons.edit')"></i> {{$t('public.edit')}}
                                                    </a>
                                                    <a @click="$refs.FormModal.destroy(row.id)" class="dropdown-item dropdownItem" href="javascript:;">
                                                        <i :class="$t('icons.delete')"></i> {{$t('public.delete')}}
                                                    </a>
                                                </div>
                                            </div>
                                        </TableBody>
                                    </template>
                                    <template #empty>
                                        <TableBodyCell colspan="4">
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
import FormModal from '../../Components/Modals/Resource/Add.vue';

///////////////////////////////
export default {
    components: { LayoutDefault,FormModal,DataTable,TableBody,TableHead,TableBodyCell },
    setup() { return { Tr } },
    data() {
        return { 
            filter: {
                category_id:null,
                search:null,
            },
            resources: [],
            categories: [],
            pagination:{page:1,total:1},
            loader: false
        }
    },
    methods: {
        fetchData(query) {
            this.resources = [];
            this.loader = true;
            let rData = { params: { page: query?query.page:this.pagination.page,filter:this.filter } };
            this.$axios.get('resources', rData).then(({ data }) => {
                this.resources = data.success.resources.data;
                this.categories=data.success.categories
                this.pagination.page=data.success.resources.current_page
                this.pagination.total=data.success.resources.total
                if(!data.success.resources.data.length&&rData.params.page!=1){this.fetchData({page:1})}
            }).finally(() => this.loader = false);;
        },
        clearFilter() {
            this.filter={
                category_id:null,
                search:null,
            }
            this.fetchData({page:1})
        },
    },
}
</script>
