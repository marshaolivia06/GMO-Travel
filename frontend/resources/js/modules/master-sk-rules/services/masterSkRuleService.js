import { http } from '../../../plugins/axios'

const BASE = '/v1/master-sk-rules'

export const getMasterSkRules = () =>
  http.get(BASE).then(res => res.data)

export const createMasterSkRule = data =>
  http.post(BASE, data).then(res => res.data)

export const updateMasterSkRule = (id, data) =>
  http.put(`${BASE}/${id}`, data).then(res => res.data)

export const deleteMasterSkRule = id =>
  http.delete(`${BASE}/${id}`).then(res => res.data)
