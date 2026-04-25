<?php

return [
  'leads.edit'   => ['leads.view'],
  'leads.delete' => ['leads.view'],
  'leads.create' => ['leads.view'],

  'business_type.edit'   => ['business_type.view'],
  'business_type.delete' => ['business_type.view'],
  'business_type.create' => ['business_type.view'],
 
  'lead_source.edit'   		=> ['lead_source.view'],
  'lead_source.delete'		=> ['lead_source.view'],
  'lead_source.create' 		=> ['lead_source.view'],
  
  'lead_sub_source.edit'   		=> ['lead_sub_source.view'],
  'lead_sub_source.delete'		=> ['lead_sub_source.view'],
  'lead_sub_source.create' 		=> ['lead_sub_source.view'],

  // Heatpump permissions
  'heatpump.leads.create'      => ['heatpump.leads.view'],
  'heatpump.leads.edit'        => ['heatpump.leads.view'],
  'heatpump.leads.delete'      => ['heatpump.leads.view'],
  'heatpump.salesform.edit'    => ['heatpump.salesform.view'],
  'heatpump.invoice.manage'    => ['heatpump.invoice.view'],
  'heatpump.quotation.manage'  => ['heatpump.quotation.view'],

  // BOI Leads
  'leads.boi.manage' => ['leads.boi.view'],
  'leads.boi.export' => ['leads.boi.view'],

  // Reports
  'report.manage' => ['report.view'],
];