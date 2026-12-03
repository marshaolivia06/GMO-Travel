import { http } from '../../../plugins/axios'

const BASE = '/v1/master-other-limits'

export const getMasterOtherLimits = itemCode =>
  http.get(BASE, { params: itemCode ? { item_code: itemCode } : {} }).then(res => res.data)

export const createMasterOtherLimit = data =>
  http.post(BASE, data).then(res => res.data)

export const updateMasterOtherLimit = (id, data) =>
  http.put(`${BASE}/${id}`, data).then(res => res.data)

export const deleteMasterOtherLimit = id =>
  http.delete(`${BASE}/${id}`).then(res => res.data)
