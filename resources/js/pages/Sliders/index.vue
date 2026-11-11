<template>
    <layout-default>
        <div class="page-content">
            <div class="container-fluid">
                <FormModal ref="FormModal" :fetchData="fetchData"/>
                
                <!-- start page title -->
                <div class="row">
                    <div class="col-12">
                        <div class="page-title-box d-flex align-items-center justify-content-between">
                            <h4 class="mb-0">Sliders</h4>
                            <div class="page-title-right">
                                <button type="button" @click="$refs.FormModal.create(path)" class="btn btn-success waves-effect waves-light me-2">
                                    + {{$t('public.addNew')}}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- end page title -->
                
                <!-- end page title -->
                <div class="row" > 
                    <div class="col-md-3 col-6" v-for="image in images">
                        <div class="card">
                            <div class="card-body text-center">
                                <img :src="'/storages/'+image" class="img-fluid w-100" alt="Responsive image">
                                <button type="button" @click="$refs.FormModal.destroy(image)" class="btn btn-outline-danger waves-light mt-2">
                                    <i class="fa-duotone fa-solid fa-trash"></i> {{$t('public.delete')}}
                                </button>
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
import FormModal from '../../Components/Modals/Slider/Add.vue';

///////////////////////////////
export default {
    components: { LayoutDefault,FormModal },
    data() {
        return { 
            images: [],
            path: 'images/sliders',
            loader: false
        }
    },
    created() {
        this.fetchData();
    },
    methods: {
        fetchData() {
            this.images = [];
            this.loader = true;
            let rData = { params: { path: this.path } };
            this.$axios.get('images',rData).then(({ data }) => {
                this.images = data.success.images;
            }).finally(() => this.loader = false);
        },
    },
}
</script>
