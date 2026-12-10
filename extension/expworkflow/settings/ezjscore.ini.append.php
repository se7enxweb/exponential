<?php /* #?ini charset="utf-8"?

# Copyright CJW Network and Exponential Foundation. All rights reserved.

# The designer talks to the server through ezjscore: POST <root>/ezjscore/call with
# ezjscServer_function_arguments=expworkflow::<function> and the form token (ezformtoken).
# Functions[]=expworkflow: the caller needs ezjscore/call (unlimited, or limited to the function list "expworkflow");
# every function then checks the policy expworkflow/design itself.
[ezjscServer]
FunctionList[]=expworkflow

[ezjscServer_expworkflow]
Class=expWorkflowServerFunctions
Functions[]=expworkflow

*/ ?>
