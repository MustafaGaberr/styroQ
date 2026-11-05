<template>
    <layout-default>
        <div class="page-content">
            <div class="container-fluid">
                <form-modal ref="FormModal" :fetchData="fetchData" />
                <!-- start page title -->
                <div class="row">
                    <div class="col-12">
                        <div class="page-title-box d-flex align-items-center justify-content-between">
                            <h4 class="mb-0">Settings Page</h4>
                            <div class="page-title-right">
                            </div>
                        </div>
                    </div>
                </div>
                <!-- end page title -->
                <div class="row">
                    <div class="col-md-3 col-xl-4" v-for="(setting, index) in settings">
                        <div class="card">
                            <div class="card-body">
                                <div class="float-end mt-2">
                                    <a @click="$refs.FormModal.edit(setting)" href="javascript:;">
                                        <i class="fa-duotone fa-pen-to-square fa-2x text-primary"></i>
                                    </a>
                                </div>
                                <div>
                                    <h4 class="mb-1 mt-1 text-center" > <span class="float-start">#{{index+1}} </span> {{setting.title}} </h4>
                                    <!-- <p class="text-muted mb-0 text-center"> {{setting.value}}</p> -->
                                </div>
                            </div>
                        </div>
                    </div> 
                </div>
                <!-- end row -->
            </div>
            <!-- container-fluid -->
        </div>
    </layout-default>
</template>
<script>
import LayoutDefault from '../../layouts/App.vue';
import FormModal from '../../Components/Modals/Setting/Add.vue';

///////////////////////////////
export default {
    components: { LayoutDefault,FormModal },
    data() {
        return { 
            settings: [],
            loader: false,
        }
    },
    created() {
        this.fetchData();
    },
    methods: {
        fetchData() {
            this.$axios.get('site_data').then(({ data }) => {
                this.settings = data.data;
            });
        },
    },
}
</script>
<style scoped>

</style>