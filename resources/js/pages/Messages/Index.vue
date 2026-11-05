<template>
  <LayoutDefault>
    <div class="page-content">
      <div class="container-fluid">
        <!-- start page title -->
        <div class="row">
          <div class="col-12">
            <div class="page-title-box d-flex align-items-center justify-content-between">
              <h4 class="mb-0">{{$t('messages.title')}} ( {{ pagination.total }} )</h4>
              <div class="page-title-right">
                <button type="button" @click="getExcel()" class="btn btn-success waves-effect waves-light me-2">
                  <i class="fa-solid fa-file-excel"></i> {{$t('public.export')}}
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
                <DataTable :loading="loader" filter striped sn :rows="messages" @loadData="fetchData" :pagination="pagination">
                  <template #thead>
                    <TableHead>{{$t('messages.name')}}</TableHead>
                    <TableHead>{{$t('messages.email')}}</TableHead>
                    <TableHead>{{$t('public.createdAt')}}</TableHead>
                    <TableHead>{{$t('messages.message')}}</TableHead>
                  </template>
                  <template #tbody="{row}">
                    <TableBody>
                      {{ row.name }}
                      <span v-if="row.phone"><br>{{ row.phone }}</span>
                    </TableBody>
                    <TableBody>{{ row.email }}</TableBody>
                    <TableBody>{{ moment.tz(row.created_at, 'Etc/GMT').local().format(' YYYY-MM-DD hh:mm A') }}</TableBody>
                    <TableBody style="max-width: 200px;">
                      <!-- text with break -->
                      <div class="box">{{ row.message }}</div>
                    </TableBody>
                  </template>
                  <template #empty>
                    <TableBodyCell colspan="5">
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
  </LayoutDefault>
</template>
<script>
import LayoutDefault from '../../layouts/App.vue';
import { DataTable,TableBody,TableHead,TableBodyCell } from "@jobinsjp/vue3-datatable"
import "@jobinsjp/vue3-datatable/dist/style.css"

///////////////////////////////
export default {
  components: { LayoutDefault,DataTable,TableBody,TableHead,TableBodyCell },
  
  data() {
    return { 
      userToken: null,
      messages: [],
      pagination:{page:1,total:0},
      loader: false
    }
  },
  methods: {
    fetchData(query) {
      this.messages = [];
      this.loader = true;
      let rData = { params: { page: query?query.page:1,filter:{search:query.search?query.search:null} } };
      this.$axios.get('messages', rData).then(({ data }) => {
        this.messages = data.success.messages.data;
        this.pagination.page=data.success.messages.current_page
        this.pagination.total=data.success.messages.total
        if(!data.success.messages.data.length&&rData.params.page!=1){this.fetchData({page:1})}
      }).finally(() => {
        this.loader = false;
      });
    },
    getExcel() {
      if (!this.loader) {
        this.loader=true
        this.$axios.get('export-messages',{ responseType: 'blob'}).then(({ data }) => {
          const url = window.URL.createObjectURL(new Blob([data]));
          const link = document.createElement('a');
          link.href = url;
          link.setAttribute('download', 'Clients Messages.xlsx');
          document.body.appendChild(link);
          link.click();
        }).finally(() => { this.loader=false })
      }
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